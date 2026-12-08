<?php

namespace Database\Seeders;

use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Defines the "Farm owner" role: a farmer who runs their own farm in the application. It is only DEFINED here; nobody is given it.
 * Members ask for it (role request) and an authorised person approves. The grants are a superset of the read-mostly `supplier`
 * role (when that role exists), so moving someone to it never removes access. No finance beyond viewing, no payroll, loans or roles.
 * Additive and idempotent.
 */
class FarmOwnerRoleSeeder extends Seeder
{
    public const SLUG = 'farm_owner';

    /** Canonical codes the role holds. */
    public const GRANTS = [
        'farms.manage', 'animals.manage', 'poultry.manage', 'pigs.manage', 'milk_production.manage',
        'orders.view', 'orders.create', 'accounting.view', 'wallets.view',
    ];

    /** Catalogue codes of the milk-sales module that the application checks verbatim. */
    public const LEGACY_GRANTS = ['view_sales', 'create_sales', 'update_sales'];

    public function run(): void
    {
        $this->call(PermissionCatalogSeeder::class);

        $role = PlatformRole::query()->where('slug', self::SLUG)->first() ?? tap((new PlatformRole)->forceFill([
            'slug' => self::SLUG, 'name' => 'Farm owner',
            'description' => 'A farmer running their own farm: farm, animals, production, own sales; views own finance; no payroll, loans or roles. Assigned on request only.',
            'is_system' => false, 'is_active' => true, 'is_assignable' => true,
        ]))->save();

        $ids = PlatformPermission::query()->whereIn('code', self::GRANTS)->pluck('id')->all();

        foreach (self::LEGACY_GRANTS as $code) {
            $ids[] = PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => ucfirst(str_replace('_', ' ', $code)), 'category' => 'Legacy'])->getKey();
        }

        // Everything the read-mostly supplier role holds stays available.
        $supplier = PlatformRole::query()->where('slug', 'supplier')->first();

        if ($supplier !== null) {
            array_push($ids, ...DB::table('platform_role_permissions')->where('platform_role_id', $supplier->getKey())->pluck('platform_permission_id')->all());
        }

        foreach (array_unique($ids) as $permissionId) {
            DB::table('platform_role_permissions')->insertOrIgnore(['platform_role_id' => $role->getKey(), 'platform_permission_id' => $permissionId]);
        }
    }
}
