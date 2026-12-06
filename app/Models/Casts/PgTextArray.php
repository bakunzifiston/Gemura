<?php

namespace App\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts a PostgreSQL one-dimensional text[] column to a PHP array of strings.
 *
 * @implements CastsAttributes<array<int, string>, array<int, string>|null>
 */
class PgTextArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        return static::parse((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return static::format((array) $value);
    }

    /**
     * @return array<int, string>
     */
    public static function parse(string $literal): array
    {
        $literal = trim($literal);

        if ($literal === '{}' || $literal === '') {
            return [];
        }

        if ($literal[0] !== '{' || substr($literal, -1) !== '}') {
            throw new InvalidArgumentException('Not a PostgreSQL array literal.');
        }

        $items = [];
        $current = '';
        $quoted = false;
        $inQuotes = false;
        $inner = substr($literal, 1, -1);

        for ($i = 0, $n = strlen($inner); $i < $n; $i++) {
            $ch = $inner[$i];

            if ($inQuotes) {
                if ($ch === '\\' && $i + 1 < $n) {
                    $current .= $inner[++$i];
                } elseif ($ch === '"') {
                    $inQuotes = false;
                } else {
                    $current .= $ch;
                }

                continue;
            }

            if ($ch === '"') {
                $inQuotes = true;
                $quoted = true;
            } elseif ($ch === ',') {
                $items[] = (! $quoted && $current === 'NULL') ? null : $current;
                $current = '';
                $quoted = false;
            } else {
                $current .= $ch;
            }
        }

        $items[] = (! $quoted && $current === 'NULL') ? null : $current;

        return array_values(array_filter($items, fn ($v) => $v !== null));
    }

    /**
     * @param  array<int, string>  $items
     */
    public static function format(array $items): string
    {
        $parts = array_map(
            fn ($v) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v).'"',
            array_values($items),
        );

        return '{'.implode(',', $parts).'}';
    }
}
