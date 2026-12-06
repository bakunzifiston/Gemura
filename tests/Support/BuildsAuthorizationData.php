<?php

namespace Tests\Support;

use App\Authorization\ActiveAccountContext;
use App\Http\Middleware\EnsureActiveAccount;
use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalWeight;
use App\Models\Breed;
use App\Models\Farm;
use App\Models\PigBatch;
use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use App\Models\PoultryFlock;
use App\Models\Species;
use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Synthetic roles, memberships and farm data for authorization tests.
 */
trait BuildsAuthorizationData
{
    use BuildsGemuraData;

    /**
     * @param  list<string>  $codes
     * @param  array<string, mixed>  $attributes
     */
    protected function makeRole(string $slug, array $codes = [], array $attributes = []): PlatformRole
    {
        $role = (new PlatformRole)->forceFill(array_merge(['slug' => $slug.'-'.Str::random(4), 'name' => ucfirst($slug)], $attributes));
        $role->save();

        foreach ($codes as $code) {
            $permission = PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => $code]);
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $role->id, 'platform_permission_id' => $permission->id]);
        }

        return $role;
    }

    /**
     * Gives the user an assignment: user_accounts + account_memberships.
     */
    protected function enroll(User $user, Account $account, PlatformRole $role, string $assignmentStatus = 'active', string $membershipStatus = 'active'): UserAccount
    {
        DB::table('account_memberships')->insert([
            'id' => (string) Str::uuid(), 'account_id' => $account->id, 'user_id' => $user->id,
            'status' => $membershipStatus, 'updated_at' => now(),
        ]);

        $assignment = (new UserAccount)->forceFill([
            'user_id' => $user->id, 'account_id' => $account->id, 'platform_role_id' => $role->id,
            'role' => $role->slug, 'status' => $assignmentStatus,
        ]);
        $assignment->save();

        return $assignment;
    }

    protected function inAccount(User $user, Account $account): static
    {
        return $this->actingAs($user)->withSession([EnsureActiveAccount::SESSION_KEY => $account->id]);
    }

    /**
     * Runs fixture code without account scoping.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function unscoped(callable $callback): mixed
    {
        return app(ActiveAccountContext::class)->runUnscoped($callback);
    }

    /**
     * @return array{farm: Farm, animal: Animal, flock: PoultryFlock, batch: PigBatch, weight: AnimalWeight}
     */
    protected function seedLivestock(Account $account): array
    {
        return $this->unscoped(function () use ($account) {
            $species = Species::query()->firstOrCreate(['code' => 'CATTLE'], ['name' => 'Cattle']);
            $breed = Breed::query()->firstOrCreate(['code' => 'FRIESIAN'], ['name' => 'Friesian', 'species_id' => $species->id]);

            $farm = Farm::create(['account_id' => $account->id, 'name' => 'Farm of '.$account->name, 'code' => 'F'.Str::upper(Str::random(6))]);
            $animal = Animal::create([
                'account_id' => $account->id, 'farm_id' => $farm->id, 'species_id' => $species->id, 'breed_id' => $breed->id,
                'tag_number' => 'TAG-'.Str::upper(Str::random(6)), 'gender' => 'female', 'source' => 'purchased', 'date_of_birth' => '2024-01-01',
            ]);
            $flock = PoultryFlock::create([
                'account_id' => $account->id, 'farm_id' => $farm->id, 'name' => 'Flock', 'opening_head_count' => 100,
                'current_head_count' => 100, 'started_at' => '2026-01-01',
            ]);
            $batch = PigBatch::create([
                'account_id' => $account->id, 'farm_id' => $farm->id, 'name' => 'Batch', 'opening_head_count' => 20,
                'current_head_count' => 20, 'started_at' => '2026-01-01',
            ]);
            $weight = AnimalWeight::create(['animal_id' => $animal->id, 'weight_kg' => 350, 'recorded_at' => now()]);

            return compact('farm', 'animal', 'flock', 'batch', 'weight');
        });
    }

    /**
     * Role holding every Phase 2 account permission of a module (e.g. 'farms') as "<module>.view" etc.
     *
     * @param  list<string>  $codes
     */
    protected function memberOf(Account $account, array $codes, string $roleSlug = 'member'): User
    {
        $user = $this->makeUser();
        $this->enroll($user, $account, $this->makeRole($roleSlug, $codes));

        return $user;
    }
}
