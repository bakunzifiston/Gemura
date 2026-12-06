<?php

namespace App\Support\Database;

/**
 * Additive deviations from the source schema, declared in database/reference/schema_enhancements.json.
 */
class SchemaEnhancements
{
    /** @return array<string, array<string, mixed>> */
    public static function declared(): array
    {
        $all = json_decode(file_get_contents(base_path('database/reference/schema_enhancements.json')), true, flags: JSON_THROW_ON_ERROR);
        unset($all['_comment']);

        return $all;
    }

    /**
     * The snapshot as the original schema would look: declared columns, constraints and indexes removed.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public static function strip(array $snapshot): array
    {
        foreach (self::declared() as $table => $enhancement) {
            foreach (array_keys($enhancement['columns'] ?? []) as $column) {
                unset($snapshot['tables'][$table]['columns'][$column]);
            }

            foreach (array_keys($enhancement['constraints'] ?? []) as $name) {
                unset($snapshot['tables'][$table]['constraints'][$name]);
            }

            foreach (array_keys($enhancement['indexes'] ?? []) as $name) {
                unset($snapshot['tables'][$table]['indexes'][$name]);
            }
        }

        return $snapshot;
    }
}
