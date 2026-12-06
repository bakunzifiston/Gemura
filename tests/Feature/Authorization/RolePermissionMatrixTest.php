<?php

namespace Tests\Feature\Authorization;

use App\Authorization\PermissionCatalog;
use App\Authorization\PermissionService;
use Database\Seeders\RolePermissionGrantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private const SLUGS = [
        'umucunda_a', 'umucunda_b', 'accountant', 'collector', 'viewer', 'agent', 'supplier', 'system_admin', 'admin', 'operator',
        'manager', 'veterinary_officer', 'customer', 'casual_laborer', 'leadership', 'regulator', 'regional_supervisor',
    ];

    /** @return array<string, string> slug => id */
    private function productionRoleSlugs(): array
    {
        $ids = [];
        foreach (self::SLUGS as $slug) {
            $ids[$slug] = $this->makeRole($slug, [], ['slug' => $slug])->id;
        }

        return $ids;
    }

    /** @return array<string, list<string>> */
    private function grantsByRole(): array
    {
        return DB::table('platform_role_permissions as rp')
            ->join('platform_permissions as p', 'p.id', '=', 'rp.platform_permission_id')
            ->join('platform_roles as r', 'r.id', '=', 'rp.platform_role_id')
            ->get(['r.slug', 'p.code'])->groupBy('slug')->map(fn ($g) => $g->pluck('code')->sort()->values()->all())->all();
    }

    public function test_only_the_listed_roles_receive_anything_and_exactly_what_is_listed(): void
    {
        $this->productionRoleSlugs();
        $this->seed(RolePermissionGrantSeeder::class);

        $granted = $this->grantsByRole();
        $config = config('role_permissions.grants');

        $this->assertEqualsCanonicalizing(array_keys($config), array_keys($granted));
        foreach ($config as $slug => $codes) {
            $this->assertEqualsCanonicalizing(array_unique($codes), $granted[$slug], $slug);
        }

        foreach (['collector', 'umucunda_a', 'umucunda_b', 'casual_laborer', 'operator', 'regulator', 'leadership', 'regional_supervisor'] as $none) {
            $this->assertArrayNotHasKey($none, $granted, "{$none} must receive no new permission");
        }
    }

    public function test_no_role_receives_every_new_permission_and_viewer_is_strictly_read_only(): void
    {
        $this->productionRoleSlugs();
        $this->seed(RolePermissionGrantSeeder::class);
        $granted = $this->grantsByRole();
        $all = app(PermissionCatalog::class)->accountCodes();

        $catalog = app(PermissionCatalog::class);
        $holdingEverything = collect($granted)
            ->filter(fn ($codes) => array_diff($all, $catalog->accountScope($codes)) === [])
            ->keys()->all();
        $this->assertSame(['system_admin'], $holdingEverything, 'only the account-owner role holds the whole catalogue');

        $this->assertSame(['animals.view', 'farms.view', 'milk_production.view', 'orders.view', 'pigs.view', 'poultry.view'], $granted['viewer']);
        $this->assertSame(['orders.create', 'orders.view'], $granted['supplier'], 'buyers may order and see their orders, nothing else');
        foreach (['veterinary_officer', 'agent'] as $vet) {
            $this->assertNotContains('animals.delete', app(PermissionCatalog::class)->expand($granted[$vet]));
            $this->assertNotContains('animals.create', app(PermissionCatalog::class)->expand($granted[$vet]));
        }
    }

    public function test_sensitive_permissions_are_only_granted_where_listed(): void
    {
        $this->productionRoleSlugs();
        $this->seed(RolePermissionGrantSeeder::class);
        $granted = $this->grantsByRole();

        $withRoleAssignment = collect($granted)->filter(fn ($codes) => in_array('members.assign_roles', $codes, true))->keys()->sort()->values()->all();
        $this->assertSame(['admin', 'system_admin'], $withRoleAssignment);
        $this->assertNotContains('accounting.reverse', $granted['admin'], 'reversing postings is not part of general administration');
        $this->assertNotContains('members.assign_roles', $granted['manager']);

        $withExport = collect($granted)->filter(fn ($codes) => collect($codes)->contains(fn ($c) => str_ends_with($c, '.export')))->keys()->all();
        $this->assertEqualsCanonicalizing(['system_admin', 'accountant'], $withExport);
        $this->assertContains('payroll.approve', $granted['accountant']);
        $this->assertNotContains('payroll.approve', $granted['manager']);

        foreach ($granted as $codes) {
            $this->assertSame([], array_filter($codes, fn ($c) => str_starts_with($c, 'platform.')), 'tenant roles never get platform codes');
        }
    }

    public function test_seeder_is_idempotent_additive_and_tolerates_missing_roles(): void
    {
        $this->makeRole('viewer', ['view_inventory'], ['slug' => 'viewer']); // legacy grant must survive

        $this->seed(RolePermissionGrantSeeder::class); // most roles do not exist: skipped silently
        $once = $this->grantsByRole();
        $this->seed(RolePermissionGrantSeeder::class);

        $this->assertSame($once, $this->grantsByRole());
        $this->assertContains('view_inventory', $once['viewer'], 'existing grants are never removed');
        $this->assertContains('farms.view', $once['viewer']);
        $this->assertArrayNotHasKey('manager', $once);
    }

    public function test_the_matrix_yields_the_intended_effective_permissions(): void
    {
        $ids = $this->productionRoleSlugs();
        $this->seed(RolePermissionGrantSeeder::class);
        $service = new PermissionService(app(PermissionCatalog::class));

        $effective = fn (string $slug) => $service->accountPermissionsOfRole($ids[$slug]);

        $manager = $effective('manager');
        $this->assertContains('animals.delete', $manager);
        $this->assertContains('members.edit', $manager);
        $this->assertNotContains('animals.export', $manager);
        $this->assertNotContains('members.assign_roles', $manager);

        $this->assertContains('farms.export', $effective('system_admin'));
        $this->assertEqualsCanonicalizing(['orders.create', 'orders.view'], $effective('supplier'));
    }
}
