<?php

namespace Tests\Feature\Database;

use App\Support\Database\SchemaEnhancements;
use App\Support\Database\SchemaIntrospector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Compares the schema produced by the Laravel migrations with
 * database/reference/schema_manifest.json, which was generated from the
 * schema-only restore of the original PostgreSQL dump.
 */
class SchemaCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> */
    private array $expected;

    /** @var array<string, mixed> */
    private array $actual;

    /** @var array<string, mixed> the real schema including declared enhancements */
    private array $raw;

    protected function setUp(): void
    {
        parent::setUp();

        $this->expected = json_decode(file_get_contents(base_path('database/reference/schema_manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->raw = (new SchemaIntrospector(DB::connection()))->snapshot();
        $this->actual = SchemaEnhancements::strip($this->raw);
    }

    public function test_reference_manifest_describes_79_application_tables_and_42_enums(): void
    {
        $this->assertCount(79, $this->expected['tables']);
        $this->assertCount(42, $this->expected['enums']);
    }

    public function test_table_set_matches_and_prisma_history_table_is_excluded(): void
    {
        $this->assertSame(array_keys($this->expected['tables']), array_keys($this->actual['tables']));
        $this->assertArrayNotHasKey('_prisma_migrations', $this->actual['tables']);
        $this->assertArrayHasKey('supplier_transfers', $this->actual['tables']);
        $this->assertArrayHasKey('supplier_milk_onboardings', $this->actual['tables']);
    }

    public function test_enum_types_and_value_order_match(): void
    {
        $this->assertSame($this->expected['enums'], $this->actual['enums']);
    }

    public function test_every_column_matches_in_type_nullability_and_default(): void
    {
        $diffs = [];

        foreach ($this->expected['tables'] as $table => $spec) {
            $actual = $this->actual['tables'][$table]['columns'] ?? [];

            foreach ($spec['columns'] as $column => $def) {
                if (($actual[$column] ?? null) !== $def) {
                    $diffs[] = "{$table}.{$column}: expected ".json_encode($def).' got '.json_encode($actual[$column] ?? null);
                }
            }

            foreach (array_diff(array_keys($actual), array_keys($spec['columns'])) as $extra) {
                $diffs[] = "{$table}.{$extra}: unexpected column";
            }
        }

        $this->assertSame([], $diffs);
    }

    public function test_primary_unique_and_foreign_key_constraints_match(): void
    {
        $diffs = [];
        $fkCount = 0;

        foreach ($this->expected['tables'] as $table => $spec) {
            $actual = $this->actual['tables'][$table]['constraints'] ?? [];

            if ($actual !== $spec['constraints']) {
                $diffs[] = $table.': '.json_encode(array_diff_assoc($spec['constraints'], $actual)).' vs '.json_encode(array_diff_assoc($actual, $spec['constraints']));
            }

            $fkCount += count(array_filter($actual, fn ($d) => str_starts_with($d, 'FOREIGN KEY')));
        }

        $this->assertSame([], $diffs);
        $this->assertSame(154, $fkCount, 'foreign key count');
    }

    public function test_all_indexes_match_including_unique_and_descending_ones(): void
    {
        $diffs = [];
        $count = 0;

        foreach ($this->expected['tables'] as $table => $spec) {
            $actual = $this->actual['tables'][$table]['indexes'] ?? [];
            $count += count($actual);

            if ($actual !== $spec['indexes']) {
                $diffs[] = $table;
            }
        }

        $this->assertSame([], $diffs);
        $this->assertSame(390, $count);
    }

    public function test_functions_and_triggers_match(): void
    {
        $this->assertSame($this->expected['functions'], $this->actual['functions']);

        $triggers = [];
        foreach ($this->actual['tables'] as $table => $spec) {
            foreach (array_keys($spec['triggers']) as $name) {
                $triggers[] = "{$table}.{$name}";
                $this->assertSame($this->expected['tables'][$table]['triggers'][$name], $spec['triggers'][$name]);
            }
        }

        sort($triggers);
        $this->assertSame(['inventory_sales.inventory_sales_updated_at', 'payroll_suppliers.update_payroll_suppliers_updated_at'], $triggers);
    }

    public function test_whole_snapshot_is_identical_to_the_reference(): void
    {
        $this->assertSame($this->expected, $this->actual);
    }

    public function test_declared_enhancements_exist_exactly_as_declared_and_nothing_else_deviates(): void
    {
        foreach (SchemaEnhancements::declared() as $table => $enhancement) {
            foreach ($enhancement['columns'] as $column => $definition) {
                $this->assertSame($definition, $this->raw['tables'][$table]['columns'][$column] ?? null, "{$table}.{$column}");
            }

            foreach ($enhancement['constraints'] as $name => $definition) {
                $this->assertSame($definition, $this->raw['tables'][$table]['constraints'][$name] ?? null, $name);
            }

            foreach ($enhancement['indexes'] as $name => $definition) {
                $this->assertSame($definition, $this->raw['tables'][$table]['indexes'][$name] ?? null, $name);
            }
        }

        $this->assertSame(['accounting_transactions'], array_keys(SchemaEnhancements::declared()), 'every enhancement needs a reviewed entry in the ledger');
    }
}
