<?php

namespace Tests\Feature\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Every table has a model and every foreign key in the schema is
 * exposed as a BelongsTo relation (and its inverse HasMany).
 */
class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, class-string<Model>> table => model class */
    private function models(): array
    {
        $map = [];

        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            $model = new $class;
            $map[$model->getTable()] = $class;
        }

        return $map;
    }

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        return json_decode(file_get_contents(base_path('database/reference/schema_manifest.json')), true);
    }

    public function test_each_table_has_exactly_one_model_and_no_model_has_a_missing_table(): void
    {
        $models = $this->models();
        $tables = array_keys($this->manifest()['tables']);

        $this->assertCount(79, $models);
        $this->assertEqualsCanonicalizing($tables, array_keys($models));
        $this->assertArrayNotHasKey('_prisma_migrations', $models);

        foreach ($models as $table => $class) {
            $this->assertTrue(Schema::hasTable($table), "{$class} points to missing table {$table}");
        }
    }

    public function test_fillable_and_cast_attributes_exist_as_columns(): void
    {
        foreach ($this->models() as $table => $class) {
            $columns = Schema::getColumnListing($table);
            $model = new $class;

            foreach ($model->getFillable() as $attribute) {
                $this->assertContains($attribute, $columns, "{$class}::\$fillable has unknown column {$attribute}");
            }

            foreach (array_keys($model->getCasts()) as $attribute) {
                $this->assertContains($attribute, $columns, "{$class} casts unknown column {$attribute}");
            }
        }
    }

    public function test_every_single_column_foreign_key_has_a_matching_belongs_to_and_inverse_has_many(): void
    {
        $models = $this->models();
        $checked = 0;

        foreach ($this->manifest()['tables'] as $table => $spec) {
            foreach ($spec['constraints'] as $definition) {
                if (! preg_match('/^FOREIGN KEY \((\w+)\) REFERENCES (\w+)\((\w+)\)/', $definition, $m)) {
                    continue;
                }

                [, $column, $parentTable, $parentKey] = $m;
                $child = new $models[$table];
                $parent = new $models[$parentTable];

                $belongsTo = $this->relationsOf($child, BelongsTo::class)
                    ->first(fn (BelongsTo $r) => $r->getForeignKeyName() === $column);
                $this->assertNotNull($belongsTo, "{$table}.{$column} has no BelongsTo");
                $this->assertSame($parentTable, $belongsTo->getRelated()->getTable());
                $this->assertSame($parentKey, $belongsTo->getOwnerKeyName());

                $hasMany = $this->relationsOf($parent, HasMany::class)
                    ->first(fn (HasMany $r) => $r->getForeignKeyName() === $column && $r->getRelated()->getTable() === $table);
                $this->assertNotNull($hasMany, "{$parentTable} has no HasMany for {$table}.{$column}");

                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(150, $checked, 'single-column FKs checked');
    }

    public function test_composite_key_tables_are_pivots_without_a_surrogate_key(): void
    {
        $models = $this->models();

        foreach (['platform_role_permissions', 'farm_species_focus'] as $table) {
            $model = new $models[$table];
            $this->assertNull($model->getKeyName(), $table);
            $this->assertFalse($model->usesTimestamps(), $table);
        }
    }

    public function test_uuid_primary_keys_are_non_incrementing_strings(): void
    {
        foreach ($this->models() as $table => $class) {
            $model = new $class;

            if ($model->getKeyName() === null) {
                continue;
            }

            $this->assertFalse($model->getIncrementing(), $table);
            $this->assertSame('string', $model->getKeyType(), $table);
        }
    }

    /** @return Collection<int, Relation> */
    private function relationsOf(Model $model, string $type)
    {
        $found = collect();

        foreach ((new ReflectionClass($model))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->class !== $model::class || $method->getNumberOfParameters() > 0) {
                continue;
            }

            $returnType = (string) $method->getReturnType();

            if ($returnType === $type) {
                $found->push($model->{$method->getName()}());
            }
        }

        return $found;
    }
}
