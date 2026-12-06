<?php

namespace Database\Seeders;

use App\Authorization\PermissionCatalog;
use App\Models\PlatformPermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Adds the canonical permission codes of config/permissions.php to the
 * platform_permissions catalogue. It only INSERTS MISSING CODES and never
 * grants anything to any role: the role x permission matrix is pending approval
 * (see docs/architecture/ROLE_AND_PERMISSION_MODEL.md, U7).
 */
class PermissionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = app(PermissionCatalog::class);

        foreach ([...$catalog->accountCodes(), ...$catalog->platformCodes()] as $code) {
            if (PlatformPermission::query()->where('code', $code)->exists()) {
                continue;
            }

            $parts = explode('.', $code);
            $action = array_pop($parts);
            $module = implode(' ', array_map(fn ($p) => str_replace('_', ' ', $p), $parts));

            (new PlatformPermission)->forceFill([
                'code' => $code,
                'name' => ucfirst($action).' '.$module,
                'category' => Str::headline($parts[0] === 'platform' ? 'Platform' : $parts[0]),
            ])->save();
        }
    }
}
