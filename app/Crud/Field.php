<?php

namespace App\Crud;

use App\Rules\ExistsInActiveAccount;
use App\Rules\JsonObject;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Declarative description of one attribute of a resource: how it is validated,
 * rendered in forms/tables and filtered.
 */
final class Field
{
    public bool $required = false;

    public bool $onIndex = true;

    public bool $onForm = true;

    public bool $onShow = true;

    public bool $filterable = false;

    public bool $immutable = false;

    public mixed $default = null;

    /** @var list<mixed> */
    public array $extraRules = [];

    /**
     * @param  array<string, mixed>  $config
     */
    private function __construct(public readonly string $key, public readonly string $type, public array $config = []) {}

    public static function text(string $key, int $max = 255): self
    {
        return new self($key, 'text', ['max' => $max]);
    }

    public static function textarea(string $key, int $max = 5000): self
    {
        return (new self($key, 'textarea', ['max' => $max]))->hideOnIndex();
    }

    public static function integer(string $key, ?int $min = null, ?int $max = null): self
    {
        return new self($key, 'integer', ['min' => $min, 'max' => $max]);
    }

    public static function decimal(string $key, int $precision, int $scale, ?float $min = null, ?float $max = null): self
    {
        return new self($key, 'decimal', ['precision' => $precision, 'scale' => $scale, 'min' => $min, 'max' => $max]);
    }

    public static function date(string $key): self
    {
        return new self($key, 'date');
    }

    public static function datetime(string $key): self
    {
        return new self($key, 'datetime');
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function enum(string $key, string $enum): self
    {
        return (new self($key, 'enum', ['enum' => $enum]))->filterable();
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function enumArray(string $key, string $enum): self
    {
        return new self($key, 'enum_array', ['enum' => $enum]);
    }

    /**
     * Foreign key to another resource's model.
     *
     * @param  class-string<Model>  $model
     * @param  string  $relation  Eloquent relation name on the resource model (for display and eager loading)
     * @param  string  $label  column of the related model used as its label
     * @param  string|null  $parentKey  column of the related model that parents it (used to filter options client-side)
     */
    public static function relation(string $key, string $relation, string $model, string $label = 'name', ?string $parentKey = null, ?string $dependsOn = null): self
    {
        return (new self($key, 'relation', compact('relation', 'model', 'label', 'parentKey', 'dependsOn')))->filterable();
    }

    /** One of a fixed list of string values (labels: lang "choices.<key>.<value>"). */
    public static function choice(string $key, array $values): self
    {
        return (new self($key, 'choice', ['values' => $values]))->filterable();
    }

    /** A text[] column shown as a list (not editable through generic forms). */
    public static function tags(string $key): self
    {
        return (new self($key, 'tags'))->hideOnForm();
    }

    public static function boolean(string $key): self
    {
        return new self($key, 'boolean');
    }

    /** A JSON object entered as text (stored as jsonb). */
    public static function json(string $key): self
    {
        return (new self($key, 'json'))->hideOnIndex();
    }

    /**
     * Restricts a relation's options AND accepted values (e.g. to the account's counterparties).
     *
     * @param  Closure(Builder): mixed  $scope
     */
    public function scopedBy(Closure $scope): self
    {
        $this->config['scope'] = $scope;

        return $this;
    }

    public static function computed(string $key, string $format = 'text'): self
    {
        return (new self($key, 'computed', ['format' => $format]))->hideOnForm();
    }

    public function required(): self
    {
        $this->required = true;

        return $this;
    }

    public function hideOnIndex(): self
    {
        $this->onIndex = false;

        return $this;
    }

    /** Not shown on the record page (e.g. columns that only make sense in a list). */
    public function hideOnShow(): self
    {
        $this->onShow = false;

        return $this;
    }

    public function hideOnForm(): self
    {
        $this->onForm = false;

        return $this;
    }

    public function filterable(): self
    {
        $this->filterable = true;

        return $this;
    }

    /** Removes the list filter of this field (e.g. when a tab already does the job). */
    public function notFilterable(): self
    {
        $this->filterable = false;

        return $this;
    }

    /** Can be set when creating but never changed afterwards. */
    public function immutable(): self
    {
        $this->immutable = true;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /**
     * @param  list<mixed>  $rules
     */
    public function rules(array $rules): self
    {
        $this->extraRules = array_merge($this->extraRules, $rules);

        return $this;
    }

    public function isRelation(): bool
    {
        return $this->type === 'relation';
    }

    /**
     * Validation rules. Relation ids use the related model's *scoped* query, so ids of
     * other accounts fail exactly like unknown ids.
     *
     * @return list<mixed>
     */
    public function validationRules(): array
    {
        $rules = [$this->required ? 'required' : 'nullable'];

        $rules = array_merge($rules, match ($this->type) {
            'text' => ['string', 'max:'.$this->config['max']],
            'textarea' => ['string', 'max:'.$this->config['max']],
            'integer' => array_values(array_filter(['integer', isset($this->config['min']) ? 'min:'.$this->config['min'] : null, isset($this->config['max']) ? 'max:'.$this->config['max'] : null])),
            'decimal' => array_values(array_filter([
                'numeric', 'decimal:0,'.$this->config['scale'],
                $this->config['min'] !== null ? 'min:'.$this->config['min'] : null,
                'max:'.($this->config['max'] ?? (10 ** ($this->config['precision'] - $this->config['scale']) - 1)),
            ])),
            'date' => ['date_format:Y-m-d'],
            'datetime' => ['date'],
            'enum' => [Rule::enum($this->config['enum'])],
            'enum_array' => ['array', 'min:1'],
            'relation' => [new ExistsInActiveAccount($this->config['model'], $this->config['scope'] ?? null)],
            'choice' => [Rule::in($this->config['values'])],
            'boolean' => ['boolean'],
            'json' => ['json', new JsonObject],
            default => [],
        });

        if ($this->type === 'enum_array') {
            $rules[] = 'bail';
        }

        return array_merge($rules, $this->extraRules);
    }

    /**
     * @return array<string, array<int, mixed>> rules for nested keys (enum arrays)
     */
    public function nestedRules(): array
    {
        return $this->type === 'enum_array' ? ["{$this->key}.*" => [Rule::enum($this->config['enum'])]] : [];
    }

    /**
     * Value to show in an input for the given model (or the default).
     */
    public function formValue(?Model $model): mixed
    {
        $value = $model?->getAttribute($this->key) ?? $this->default;

        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $this->type === 'date' ? $value->format('Y-m-d') : $value->format('Y-m-d\TH:i'),
            $this->type === 'json' => $value === null ? null : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            is_array($value) => array_map(fn ($v) => $v instanceof BackedEnum ? $v->value : $v, $value),
            default => $value,
        };
    }

    public function map(Closure $callback): mixed
    {
        return $callback($this);
    }
}
