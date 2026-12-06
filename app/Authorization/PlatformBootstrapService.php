<?php

namespace App\Authorization;

use App\Models\Account;
use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Database\Seeders\PermissionCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * One-time creation of the first platform administrator inside a dedicated
 * account of type "admin". Reachable only from the console (never from a route).
 */
class PlatformBootstrapService
{
    public const ACCOUNT_CODE = 'PLATFORM';

    public const ROLE_SLUG = 'platform_admin';

    public function __construct(
        private readonly PermissionCatalog $catalog,
        private readonly AuditLogger $audit,
    ) {}

    public function isBootstrapped(): bool
    {
        return DB::table('user_accounts as ua')
            ->join('accounts as a', 'a.id', '=', 'ua.account_id')
            ->where('a.type', 'admin')
            ->exists();
    }

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: ?string}  $profile
     *
     * @throws RuntimeException when already bootstrapped or the identity is already in use
     */
    public function bootstrap(array $profile, string $password): User
    {
        if ($this->isBootstrapped()) {
            throw new RuntimeException('The platform has already been bootstrapped. This command can only run once.');
        }

        $email = mb_strtolower(trim($profile['email']));
        $phone = isset($profile['phone']) && trim($profile['phone']) !== '' ? trim($profile['phone']) : null;

        $taken = User::query()->whereRaw('lower(email) = ?', [$email])
            ->when($phone, fn ($q) => $q->orWhere('phone', $phone))->exists();

        if ($taken) {
            throw new RuntimeException('A user with that e-mail address or phone number already exists; refusing to promote an existing user.');
        }

        return DB::transaction(function () use ($profile, $password, $email, $phone) {
            (new PermissionCatalogSeeder)->run();

            $account = (new Account)->forceFill([
                'code' => self::ACCOUNT_CODE,
                'name' => 'Gemura Platform',
                'type' => 'admin',
                'status' => 'active',
            ]);
            $account->save();

            $role = PlatformRole::query()->where('slug', self::ROLE_SLUG)->first() ?? (new PlatformRole)->forceFill([
                'slug' => self::ROLE_SLUG,
                'name' => 'Platform administrator',
                'description' => 'Platform-level administration only. Confers no access to account business records.',
                'is_system' => true,
                'is_assignable' => false,
                'is_active' => true,
            ]);
            $role->save();

            // The role carries exactly the platform-scope codes; it is re-synced, never widened.
            $ids = DB::table('platform_permissions')->whereIn('code', $this->catalog->platformCodes())->pluck('id');
            DB::table('platform_role_permissions')->where('platform_role_id', $role->getKey())->delete();
            DB::table('platform_role_permissions')->insert($ids->map(fn ($id) => [
                'platform_role_id' => $role->getKey(), 'platform_permission_id' => $id,
            ])->all());

            $user = new User([
                'first_name' => trim($profile['first_name']),
                'last_name' => trim($profile['last_name']),
                'name' => trim($profile['first_name']).' '.trim($profile['last_name']),
                'email' => $email,
                'phone' => $phone,
                'default_account_id' => $account->getKey(),
            ]);
            $user->password_hash = Hash::make($password);
            $user->save();

            DB::table('account_memberships')->insert([
                'id' => (string) Str::uuid(), 'account_id' => $account->getKey(), 'user_id' => $user->getKey(),
                'status' => 'active', 'member_since' => now(), 'updated_at' => now(),
            ]);

            (new UserAccount)->forceFill([
                'user_id' => $user->getKey(), 'account_id' => $account->getKey(),
                'platform_role_id' => $role->getKey(), 'role' => $role->slug, 'status' => 'active',
            ])->save();

            // No secrets, no personal data in the audit trail: ids only.
            $this->audit->record('platform_bootstrapped', 'user', (string) $user->getKey(), $user, [
                'account_id' => $account->getKey(),
                'role' => $role->slug,
                'platform_permissions' => $this->catalog->platformCodes(),
            ]);

            return $user->refresh();
        });
    }
}
