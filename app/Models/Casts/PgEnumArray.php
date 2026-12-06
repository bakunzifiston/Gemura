<?php

namespace App\Models\Casts;

use BackedEnum;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts a PostgreSQL enum[] column to an array of PHP backed enums.
 *
 * Usage in a model: `'modes' => PgEnumArray::class.':'.FarmProductionMode::class`
 *
 * @implements CastsAttributes<array<int, BackedEnum>, array<int, BackedEnum|string>|null>
 */
class PgEnumArray implements CastsAttributes
{
    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public function __construct(protected string $enum)
    {
        if (! str_contains($enum, '\\')) {
            $this->enum = 'App\\Enums\\'.$enum;
        }

        if (! is_subclass_of($this->enum, BackedEnum::class)) {
            throw new InvalidArgumentException("{$enum} is not a backed enum.");
        }
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        return array_map(fn (string $v) => ($this->enum)::from($v), PgTextArray::parse((string) $value));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $values = array_map(
            fn ($v) => ($v instanceof BackedEnum ? $v : ($this->enum)::from($v))->value,
            (array) $value,
        );

        return PgTextArray::format($values);
    }
}
