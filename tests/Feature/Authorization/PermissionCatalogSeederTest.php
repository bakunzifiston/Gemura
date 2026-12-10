<?php

namespace Tests\Feature\Authorization;

use App\Authorization\PermissionCatalog;
use App\Models\PlatformPermission;
use Database\Seeders\PermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermissionCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_adds_every_canonical_code_once_and_grants_nothing(): void
    {
        $this->seed(PermissionCatalogSeeder::class);
        $this->seed(PermissionCatalogSeeder::class); // idempotent

        $catalog = app(PermissionCatalog::class);
        $expected = [...$catalog->accountCodes(), ...$catalog->platformCodes()];

        $this->assertEqualsCanonicalizing($expected, PlatformPermission::query()->pluck('code')->all());
        $this->assertCount(75, $expected);
        $this->assertSame(0, DB::table('platform_role_permissions')->count(), 'no role receives any permission until the matrix is approved');
    }

    public function test_existing_legacy_codes_are_left_untouched(): void
    {
        (new PlatformPermission)->forceFill(['code' => 'view_inventory', 'name' => 'View inventory', 'category' => 'Inventory'])->save();

        $this->seed(PermissionCatalogSeeder::class);

        $this->assertSame('View inventory', PlatformPermission::query()->where('code', 'view_inventory')->value('name'));
    }

    public function test_every_platform_code_is_a_registered_gate(): void
    {
        foreach (app(PermissionCatalog::class)->platformCodes() as $code) {
            $this->assertTrue(Gate::has($code), $code);
        }
    }
}
