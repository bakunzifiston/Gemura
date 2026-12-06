<?php

namespace Database\Seeders;

use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Applies config/role_permissions.php. Additive and idempotent: roles that do not
 * exist are skipped, existing grants are never removed.
 */
class RolePermissionGrantSeeder extends Seeder
{
    /** @var array<string, int> role slug => grants added */
    public array $added = [];

    /** @var list<string> */
    public array $missingRoles = [];

    public function run(): void
    {
        $this->call(PermissionCatalogSeeder::class);

        foreach (config('role_permissions.grants') as $slug => $codes) {
            $role = PlatformRole::query()->where('slug', $slug)->first();

            if ($role === null) {
                $this->missingRoles[] = $slug;

                continue;
            }

            $this->added[$slug] = 0;

            foreach ($codes as $code) {
                $permission = PlatformPermission::query()->where('code', $code)->firstOrFail();

                $this->added[$slug] += DB::table('platform_role_permissions')->insertOrIgnore([
                    'platform_role_id' => $role->getKey(),
                    'platform_permission_id' => $permission->getKey(),
                ]);
            }
        }
    }
}
