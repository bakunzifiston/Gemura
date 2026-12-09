<?php

namespace App\Crud;

use App\Support\AccountProfile;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns resource metadata and records into what views display (labels, values, options).
 */
class Presenter
{
    public function label(Resource $resource, Field $field): string
    {
        $key = "resources.{$resource->slug()}.fields.{$field->key}";

        return trans()->has($key) ? __($key) : __('resources.common.fields.'.$field->key);
    }

    public function enumLabel(string $enumClass, BackedEnum|string $value): string
    {
        $value = $value instanceof BackedEnum ? $value->value : $value;

        return __('enums.'.class_basename($enumClass).'.'.$value);
    }

    /**
     * @return array<string, string> value => label
     */
    public function enumOptions(Field $field): array
    {
        $enum = $field->config['enum'];

        return collect($enum::cases())->mapWithKeys(fn (BackedEnum $c) => [$c->value => $this->enumLabel($enum, $c)])->all();
    }

    /**
     * @return array<string, string> value => label for a "choice" field
     */
    public function choiceOptions(Field $field): array
    {
        return collect($field->config['values'])->mapWithKeys(fn ($v) => [$v => trans()->has("choices.{$field->key}.{$v}") ? __("choices.{$field->key}.{$v}") : $v])->all();
    }

    /**
     * Options of a relation field, limited to what the active account may see (scoped query).
     *
     * @return Collection<int, array{id: string, label: string, parent: ?string}>
     */
    public function relationOptions(Field $field): Collection
    {
        $c = $field->config;
        $columns = array_filter(['id', $c['label'], $c['parentKey']]);

        $query = $c['model']::query();

        if (isset($c['scope'])) {
            $c['scope']($query);
        }

        return $query->orderBy($c['label'])->limit(500)->get($columns)->map(fn (Model $m) => [
            'id' => (string) $m->getKey(),
            'label' => (string) $m->getAttribute($c['label']),
            'parent' => $c['parentKey'] ? (string) $m->getAttribute($c['parentKey']) : null,
        ]);
    }

    /**
     * Plain-text value of a field for tables and detail pages.
     */
    public function display(Field $field, Model $record): string
    {
        $value = $record->getAttribute($field->key);

        if ($field->type === 'relation') {
            $related = $record->getRelationValue($field->config['relation']);

            return $related ? (string) $related->getAttribute($field->config['label']) : '—';
        }

        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field->type) {
            'enum' => $this->enumLabel($field->config['enum'], $value),
            'enum_array' => collect($value)->map(fn ($v) => $this->enumLabel($field->config['enum'], $v))->implode(', '),
            'boolean' => $value ? __('crud.yes') : __('crud.no'),
            'tags' => implode(', ', (array) $value),
            'choice' => trans()->has("choices.{$field->key}.{$value}") ? __("choices.{$field->key}.{$value}") : (string) $value,
            'json' => Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), 80),
            'date' => $value->format('Y-m-d'),
            'datetime' => $value->format('Y-m-d H:i'),
            'decimal' => is_numeric($value) ? number_format((float) $value, (int) $field->config['scale'], '.', '') : (string) $value,
            // What a collection centre buys from its suppliers is its COLLECTION, so the sales list says so in the direction column.
            'computed' => $field->key === 'sale_direction' && $value === 'bought' && auth()->user() && app(AccountProfile::class)->isCollectionCentre(auth()->user())
                ? __('dairy.sale.tab_collection')
                : (is_numeric($value) ? number_format((float) $value, 2, '.', '') : (trans()->has("choices.{$field->key}.{$value}") ? __("choices.{$field->key}.{$value}") : (string) $value)),
            default => Str::limit((string) $value, 120),
        };
    }
}
