<?php

namespace Tests\Feature\Farm;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Gate G4: account isolation and the permission matrix for every resource.
 */
class ResourceIsolationAndPermissionsTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function accountSlugs(): array
    {
        return array_combine(self::ACCOUNT_SLUGS, array_map(fn ($s) => [$s], self::ACCOUNT_SLUGS));
    }

    #[DataProvider('accountSlugs')]
    public function test_records_of_another_account_cannot_be_read_changed_or_deleted(string $slug): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $userA = $this->farmManager($a);
        $userB = $this->farmManager($b);
        $mine = $this->createWorld($userA, $a);
        $theirs = $this->createWorld($userB, $b);
        $before = AuditLog::query()->count();

        $this->inAccount($userA, $a);
        $this->get("/{$slug}/{$theirs[$slug]}")->assertNotFound();
        $this->get("/{$slug}/{$theirs[$slug]}/edit")->assertNotFound();
        $this->put("/{$slug}/{$theirs[$slug]}", $this->payload($slug, $mine))->assertNotFound();
        $this->delete("/{$slug}/{$theirs[$slug]}")->assertNotFound();
        $this->getJson("/{$slug}")->assertJsonCount(1, 'data')->assertJsonMissing(['id' => $theirs[$slug]]);

        $this->assertSame($before, AuditLog::query()->count(), 'refused requests leave no side effects');

        // The foreign record is untouched.
        $this->inAccount($userB, $b)->getJson("/{$slug}/{$theirs[$slug]}")->assertOk();
    }

    public function test_parents_of_another_account_cannot_be_referenced_in_new_records(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $userA = $this->farmManager($a);
        $mine = $this->createWorld($userA, $a);
        $theirs = $this->createWorld($this->farmManager($b), $b);

        $this->inAccount($userA, $a);
        $cases = [
            'animal-weights' => 'animal_id', 'animal-health' => 'animal_id', 'animal-breeding' => 'animal_id', 'animal-calving' => 'mother_id',
            'flock-records' => 'flock_id', 'flock-movements' => 'flock_id', 'pig-weights' => 'batch_id',
        ];
        $parentOf = ['animal_id' => 'animals', 'mother_id' => 'animals', 'flock_id' => 'poultry', 'batch_id' => 'pigs'];

        foreach ($cases as $slug => $key) {
            $payload = array_merge($this->payload($slug, $mine), [$key => $theirs[$parentOf[$key]]]);
            $this->post("/{$slug}", $payload)->assertSessionHasErrors($key);
        }

        $this->post('/animals', array_merge($this->payload('animals', $mine), ['farm_id' => $theirs['farms']]))->assertSessionHasErrors('farm_id');
        $this->post('/animals', array_merge($this->payload('animals', $mine), ['mother_id' => $theirs['animals']]))->assertSessionHasErrors('mother_id');
        $this->post('/poultry', array_merge($this->payload('poultry'), ['farm_id' => $theirs['farms']]))->assertSessionHasErrors('farm_id');
        $this->post('/pig-farrowings', array_merge($this->payload('pig-farrowings'), ['pig_batch_id' => $theirs['pigs']]))->assertSessionHasErrors('pig_batch_id');
        $this->post('/pig-farrowings', array_merge($this->payload('pig-farrowings'), ['sow_animal_id' => $theirs['animals']]))->assertSessionHasErrors('sow_animal_id');
    }

    public function test_forms_only_offer_parents_of_the_active_account(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $this->createWorld($userB = $this->farmManager($b), $b);
        $this->inAccount($userB, $b)->post('/farms', ['name' => 'Secret Farm of B', 'status' => 'active']);
        $userA = $this->farmManager($a);

        $this->inAccount($userA, $a)->get('/animals/create')->assertOk()->assertDontSee('Secret Farm of B');
        $this->get('/farms')->assertDontSee('Secret Farm of B');
    }

    #[DataProvider('accountSlugs')]
    public function test_read_only_members_can_view_but_never_change_anything(string $slug): void
    {
        $account = $this->makeAccount();
        $w = $this->createWorld($this->farmManager($account), $account);
        $viewer = $this->memberOf($account, ['farms.view', 'animals.view', 'poultry.view', 'pigs.view'], 'viewer');

        $this->inAccount($viewer, $account);
        $this->get("/{$slug}")->assertOk();
        $this->get("/{$slug}/{$w[$slug]}")->assertOk()->assertDontSee(route("{$slug}.edit", $w[$slug]), false);
        $this->get("/{$slug}/create")->assertForbidden();
        $this->get("/{$slug}/{$w[$slug]}/edit")->assertForbidden();
        $this->post("/{$slug}", $this->payload($slug, $w))->assertForbidden();
        $this->put("/{$slug}/{$w[$slug]}", $this->payload($slug, $w))->assertForbidden();
        $this->delete("/{$slug}/{$w[$slug]}")->assertForbidden();
    }

    #[DataProvider('accountSlugs')]
    public function test_members_without_the_modules_permission_get_nothing(string $slug): void
    {
        $account = $this->makeAccount();
        $w = $this->createWorld($this->farmManager($account), $account);
        $other = collect(['farms', 'animals', 'poultry', 'pigs'])->reject(fn ($m) => $m === self::MODULE_OF[$slug])->map(fn ($m) => "{$m}.manage")->all();
        $outsider = $this->memberOf($account, $other, 'other-module');

        $this->inAccount($outsider, $account);
        $this->get("/{$slug}")->assertForbidden();
        $this->get("/{$slug}/{$w[$slug]}")->assertForbidden();
        $this->post("/{$slug}", $this->payload($slug, $w))->assertForbidden();
        $this->delete("/{$slug}/{$w[$slug]}")->assertForbidden();
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $account = $this->makeAccount();
        $w = $this->createWorld($this->farmManager($account), $account);

        $creator = $this->memberOf($account, ['farms.view', 'farms.create'], 'creator');
        $this->inAccount($creator, $account)->post('/farms', $this->payload('farms'))->assertRedirect();
        $this->put("/farms/{$w['farms']}", $this->payload('farms'))->assertForbidden();
        $this->delete("/farms/{$w['farms']}")->assertForbidden();

        $editor = $this->memberOf($account, ['farms.view', 'farms.edit'], 'editor');
        $this->inAccount($editor, $account)->put("/farms/{$w['farms']}", $this->payload('farms'))->assertRedirect();
        $this->post('/farms', $this->payload('farms'))->assertForbidden();
        $this->delete("/farms/{$w['farms']}")->assertForbidden();

        $deleter = $this->memberOf($account, ['farms.view', 'farms.delete'], 'deleter');
        $this->inAccount($deleter, $account)->post('/farms', $this->payload('farms'))->assertForbidden();
        $this->put("/farms/{$w['farms']}", $this->payload('farms'))->assertForbidden();
    }

    public function test_actions_in_the_ui_are_hidden_when_not_allowed_and_enforced_regardless(): void
    {
        $account = $this->makeAccount();
        $w = $this->createWorld($this->farmManager($account), $account);
        $viewer = $this->memberOf($account, ['farms.view'], 'viewer');

        $page = $this->inAccount($viewer, $account)->get("/farms/{$w['farms']}")->assertOk();
        $page->assertDontSee(__('crud.actions.edit'))->assertDontSee(__('crud.actions.delete'));
        $this->get('/farms')->assertDontSee(__('crud.actions.create'));
    }

    public function test_sidebar_lists_only_permitted_modules(): void
    {
        $account = $this->makeAccount();
        $viewer = $this->memberOf($account, ['farms.view', 'pigs.view'], 'viewer');

        $this->inAccount($viewer, $account)->get('/')->assertOk()
            ->assertSee(route('farms.index'), false)->assertSee(route('pigs.index'), false)
            ->assertDontSee(route('animals.index'), false)->assertDontSee(route('poultry.index'), false)
            ->assertDontSee('/platform/species', false);
    }

    public function test_reference_data_is_managed_by_platform_users_only(): void
    {
        $account = $this->makeAccount();
        $tenantAdmin = $this->memberOf($account, ['farms.manage', 'animals.manage', 'platform.reference_data.manage', 'members.assign_roles'], 'tenant-admin');

        $this->inAccount($tenantAdmin, $account);
        foreach (['species', 'breeds'] as $slug) {
            $this->get("/platform/{$slug}")->assertForbidden();
            $this->post("/platform/{$slug}", ['code' => 'x', 'name' => 'x'])->assertForbidden();
        }

        $platform = $this->platformUser();
        $this->actingAs($platform)->get('/platform/species')->assertOk();
        $this->get('/platform/breeds')->assertOk();

        $noPermission = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($noPermission)->get('/platform/species')->assertForbidden();
    }
}
