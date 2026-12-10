<?php

namespace App\Crud;

use App\Services\Farm\DefaultResourceService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Definition of a manageable resource. The generic ResourceController, views,
 * routes, validation and audit trail are all driven by it.
 */
abstract class Resource
{
    /** @return class-string<Model> */
    abstract public function model(): string;

    /** URL segment, route-name prefix and translation key (e.g. "farms"). */
    abstract public function slug(): string;

    /** Permission module: "<module>.view|create|edit|delete" (account scope). */
    abstract public function module(): string;

    /** 'account' (isolated by the active account) or 'platform' (global reference data). */
    public function scope(): string
    {
        return 'account';
    }

    /** @return list<Field> */
    abstract public function fields(): array;

    /** @return list<string> columns matched by the free-text search */
    public function searchable(): array
    {
        return [];
    }

    /** @return list<string> */
    public function actions(): array
    {
        return ['create', 'edit', 'delete'];
    }

    /** @return array{0: string, 1: string} */
    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    /**
     * Service holding the business rules of this resource.
     */
    public function service(): DefaultResourceService
    {
        return app(DefaultResourceService::class);
    }

    /**
     * Sub-lists shown on the record page: [resource class, foreign key on the child, rows].
     *
     * @return list<array{0: class-string<resource>, 1: string, 2?: int}>
     */
    public function related(): array
    {
        return [];
    }

    /**
     * Extra, resource-specific data for the record page (charts, summaries).
     *
     * @return array<string, mixed>
     */
    public function showData(Model $record): array
    {
        return [];
    }

    /** Blade partial rendered on the record page with the data of showData(). */
    public function showPartial(): ?string
    {
        return null;
    }

    /** Optional hook to add computed columns / constraints to the index query. */
    public function customizeQuery(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Link to a custom creation page used instead of the generic form (e.g. the journal form).
     *
     * @return array{route: string, ability: string, params?: array<string, string>}|null
     */
    public function createLink(): ?array
    {
        return null;
    }

    /** Platform permission guarding the routes of a platform-scope resource. */
    public function platformPermission(): string
    {
        return 'platform.reference_data.manage';
    }

    /** Route name of a dedicated edit page that replaces the generic edit form (takes the record id). */
    public function editRoute(): ?string
    {
        return null;
    }

    /** Blade partial rendered above the list (tabs, summaries) with the data of indexData(). */
    public function indexPartial(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> */
    public function indexData(): array
    {
        return [];
    }

    /**
     * Extra buttons next to "create" on the list page.
     *
     * @return list<array{label: string, route: string, icon: string}>
     */
    public function indexLinks(): array
    {
        return [];
    }

    /**
     * Extra delete-style actions of one row, for resources that are never hard-deleted (a record is "marked deleted" through a status
     * change instead). Each entry posts `fields` to `action` after a confirmation.
     *
     * @return list<array{action: string, fields: array<string, string>, body: string}>
     */
    public function rowDeleteActions(Model $row): array
    {
        return [];
    }

    /** Why a row cannot be deleted, when the person would normally be allowed to try (shown as a greyed-out icon); null = say nothing. */
    public function rowDeleteBlockedReason(Model $row): ?string
    {
        return null;
    }

    /** A different heading for the list page (null = the resource's usual title). */
    public function listTitle(): ?string
    {
        return null;
    }

    /** Text of the "create" button on the list page. */
    public function createLabel(): string
    {
        return __('crud.actions.create');
    }

    public function title(Model $record): string
    {
        foreach (['name', 'tag_number', 'code'] as $column) {
            if (filled($record->getAttribute($column))) {
                return (string) $record->getAttribute($column);
            }
        }

        return Str::substr((string) $record->getKey(), 0, 8);
    }

    /**
     * @return list<Field>
     */
    public function formFields(?Model $record = null): array
    {
        return array_values(array_filter($this->fields(), fn (Field $f) => $f->onForm && ! ($record && $f->immutable)));
    }

    /**
     * @return list<Field>
     */
    public function indexFields(): array
    {
        return array_values(array_filter($this->fields(), fn (Field $f) => $f->onIndex));
    }

    /**
     * @return list<string> relation names to eager load (prevents N+1)
     */
    public function with(): array
    {
        return array_values(array_map(fn (Field $f) => $f->config['relation'], array_filter($this->fields(), fn (Field $f) => $f->isRelation())));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(?Model $record = null): array
    {
        $rules = [];

        foreach ($this->formFields($record) as $field) {
            $rules[$field->key] = $field->validationRules();
            $rules = array_merge($rules, $field->nestedRules());
        }

        return $rules;
    }

    /**
     * A validation rule: no other record of this model may hold the same value in the column, ignoring case and surrounding spaces
     * ("Jan 2026" and "jan 2026 " are the same). The record being edited is ignored.
     */
    protected function uniqueIgnoringCase(string $column, ?Model $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column, $record): void {
            $exists = is_string($value) && trim($value) !== '' && ($this->model())::query()
                ->whereRaw("lower(trim({$column})) = ?", [mb_strtolower(trim($value))])
                ->when($record !== null, fn ($q) => $q->whereKeyNot($record->getKey()))
                ->exists();

            if ($exists) {
                $fail(__('validation.unique', ['attribute' => $attribute]));
            }
        };
    }

    public function routeName(string $action): string
    {
        return ($this->scope() === 'platform' ? 'platform.' : '').$this->slug().'.'.$action;
    }

    public function permissionAction(string $action): string
    {
        return match ($action) {
            'index', 'show' => 'view',
            'create', 'store' => 'create',
            'edit', 'update' => 'edit',
            default => 'delete',
        };
    }
}
