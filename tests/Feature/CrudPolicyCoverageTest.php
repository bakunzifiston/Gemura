<?php

namespace Tests\Feature;

use App\Authorization\PermissionCatalog;
use App\Policies\AccountResourcePolicy;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Every CRUD resource must have a policy; without one Laravel denies everything silently.
 */
class CrudPolicyCoverageTest extends TestCase
{
    public function test_every_crud_resource_model_has_a_policy_with_all_abilities(): void
    {
        foreach (config('crud.resources') as $class) {
            $resource = app($class);
            $policy = Gate::getPolicyFor($resource->model());

            $this->assertNotNull($policy, "{$class} has no policy for {$resource->model()}");

            foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
                $this->assertTrue(method_exists($policy, $ability), "{$resource->model()} policy lacks {$ability}()");
            }
        }
    }

    public function test_every_resource_slug_and_route_name_is_unique(): void
    {
        $slugs = collect(config('crud.resources'))->map(fn ($c) => app($c)->scope().':'.app($c)->slug());

        $this->assertSame($slugs->count(), $slugs->unique()->count());
    }

    /** The 25 permission codes of the production role catalogue that policies reuse. */
    private const LEGACY = [
        'view_suppliers', 'create_suppliers', 'update_suppliers', 'view_users', 'view_customers', 'create_customers', 'update_customers',
        'dashboard.view', 'view_inventory', 'manage_inventory', 'view_analytics', 'mcc_view_operations', 'mcc_manage_operations',
        'mcc_floor_operations', 'manage_users', 'view_regional_accounts', 'view_sales', 'create_sales', 'update_sales', 'view_collections',
        'mcc_accept_manifests', 'mcc_view_own_operations', 'mcc_manage_own_operations', 'create_collections', 'update_collections',
    ];

    public function test_every_action_a_resource_offers_is_backed_by_an_existing_permission_code(): void
    {
        $catalog = app(PermissionCatalog::class);
        $known = [...$catalog->accountCodes(), ...self::LEGACY];
        $map = ['index' => 'view', 'create' => 'create', 'edit' => 'edit', 'delete' => 'delete'];

        foreach (config('crud.resources') as $class) {
            $resource = app($class);

            if ($resource->scope() !== 'account') {
                continue;
            }

            $policy = Gate::getPolicyFor($resource->model());

            if (! $policy instanceof AccountResourcePolicy) {
                continue;
            }

            $permissionsFor = new \ReflectionMethod($policy, 'permissionsFor');
            $actions = ['view', ...array_map(fn ($a) => $map[$a], $resource->actions())];

            foreach ($actions as $action) {
                $codes = $permissionsFor->invoke($policy, $action);
                $this->assertNotEmpty($codes, "{$class}: action '{$action}' is offered but its policy grants it to nobody");

                foreach ($codes as $code) {
                    $this->assertContains($catalog->canonical($code), array_map([$catalog, 'canonical'], $known), "{$class}: '{$code}' is not in the permission catalogue");
                }
            }
        }
    }
}
