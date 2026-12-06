<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A resource's default ordering must name a real column, otherwise its list page crashes.
 */
class CrudOrderColumnTest extends TestCase
{
    public function test_every_resource_orders_by_an_existing_column_and_sorts_on_real_columns(): void
    {
        foreach (config('crud.resources') as $class) {
            $resource = app($class);
            $table = (new ($resource->model()))->getTable();
            $columns = Schema::getColumnListing($table);

            $this->assertContains($resource->orderBy()[0], $columns, "{$class} orders by a missing column of {$table}");
            $this->assertContains($resource->orderBy()[1], ['asc', 'desc']);

            foreach ($resource->fields() as $field) {
                if (! in_array($field->type, ['computed'], true)) {
                    $this->assertContains($field->key, $columns, "{$class} field {$field->key} is not a column of {$table}");
                }
            }
        }
    }
}
