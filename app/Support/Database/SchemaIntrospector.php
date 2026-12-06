<?php

namespace App\Support\Database;

use Illuminate\Database\ConnectionInterface;

/**
 * Produces a normalised, comparable description of a PostgreSQL schema
 * (tables, columns, constraints, indexes, enums, functions and triggers)
 * straight from the system catalogs.
 */
class SchemaIntrospector
{
    /** Tables that belong to Laravel itself and are not part of the Gemura schema. */
    public const FRAMEWORK_TABLES = ['migrations'];

    public function __construct(private readonly ConnectionInterface $db, private readonly string $schema = 'public') {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'enums' => $this->enums(),
            'tables' => $this->tables(),
            'functions' => $this->functions(),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function enums(): array
    {
        $rows = $this->db->select(
            'select t.typname, e.enumlabel
               from pg_type t
               join pg_enum e on e.enumtypid = t.oid
               join pg_namespace n on n.oid = t.typnamespace
              where n.nspname = ?
              order by t.typname, e.enumsortorder',
            [$this->schema],
        );

        $enums = [];
        foreach ($rows as $row) {
            $enums[$row->typname][] = $row->enumlabel;
        }

        return $enums;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function tables(): array
    {
        $names = collect($this->db->select(
            "select c.relname from pg_class c join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = ? and c.relkind = 'r' order by c.relname",
            [$this->schema],
        ))->pluck('relname')->reject(fn ($n) => in_array($n, self::FRAMEWORK_TABLES, true));

        $tables = [];
        foreach ($names as $name) {
            $tables[$name] = [
                'columns' => $this->columns($name),
                'constraints' => $this->constraints($name),
                'indexes' => $this->indexes($name),
                'triggers' => $this->triggers($name),
            ];
        }

        return $tables;
    }

    /**
     * Columns are keyed by name; physical order is intentionally not compared.
     *
     * @return array<string, array<string, mixed>>
     */
    private function columns(string $table): array
    {
        $rows = $this->db->select(
            'select a.attname, format_type(a.atttypid, a.atttypmod) as type, a.attnotnull,
                    pg_get_expr(d.adbin, d.adrelid) as default_expr
               from pg_attribute a
               join pg_class c on c.oid = a.attrelid
               join pg_namespace n on n.oid = c.relnamespace
               left join pg_attrdef d on d.adrelid = a.attrelid and d.adnum = a.attnum
              where n.nspname = ? and c.relname = ? and a.attnum > 0 and not a.attisdropped
              order by a.attname',
            [$this->schema, $table],
        );

        $columns = [];
        foreach ($rows as $row) {
            $columns[$row->attname] = [
                'type' => $row->type,
                'not_null' => (bool) $row->attnotnull,
                'default' => $row->default_expr,
            ];
        }

        return $columns;
    }

    /**
     * @return array<string, string>
     */
    private function constraints(string $table): array
    {
        $rows = $this->db->select(
            'select con.conname, pg_get_constraintdef(con.oid) as def
               from pg_constraint con
               join pg_class c on c.oid = con.conrelid
               join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = ? and c.relname = ? order by con.conname',
            [$this->schema, $table],
        );

        return collect($rows)->pluck('def', 'conname')->all();
    }

    /**
     * @return array<string, string>
     */
    private function indexes(string $table): array
    {
        $rows = $this->db->select(
            'select indexname, indexdef from pg_indexes where schemaname = ? and tablename = ? order by indexname',
            [$this->schema, $table],
        );

        return collect($rows)->pluck('indexdef', 'indexname')->all();
    }

    /**
     * @return array<string, string>
     */
    private function triggers(string $table): array
    {
        $rows = $this->db->select(
            'select t.tgname, pg_get_triggerdef(t.oid) as def
               from pg_trigger t
               join pg_class c on c.oid = t.tgrelid
               join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = ? and c.relname = ? and not t.tgisinternal order by t.tgname',
            [$this->schema, $table],
        );

        return collect($rows)->pluck('def', 'tgname')->all();
    }

    /**
     * @return array<string, string>
     */
    private function functions(): array
    {
        $rows = $this->db->select(
            "select p.proname, regexp_replace(p.prosrc, '\\s+', ' ', 'g') as src
               from pg_proc p join pg_namespace n on n.oid = p.pronamespace
              where n.nspname = ? and p.prokind = 'f' order by p.proname",
            [$this->schema],
        );

        return collect($rows)->mapWithKeys(fn ($r) => [$r->proname => trim($r->src)])->all();
    }
}
