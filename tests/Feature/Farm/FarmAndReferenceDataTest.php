<?php

namespace Tests\Feature\Farm;

use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Breed;
use App\Models\Farm;
use App\Models\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class FarmAndReferenceDataTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    public function test_farm_codes_are_generated_and_unique_across_all_accounts(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $userA = $this->farmManager($a);
        $userB = $this->farmManager($b);

        $this->postAs($userA, $a, 'farms', $this->payload('farms'))->assertSessionHasNoErrors();
        $code = $this->unscoped(fn () => Farm::query()->sole()->code);
        $this->assertMatchesRegularExpression('/^FRM-[A-Z0-9]{6}$/', $code);

        // The code is unique in the whole database, so another account cannot reuse it either.
        $this->postAs($userB, $b, 'farms', array_merge($this->payload('farms'), ['code' => $code]))->assertSessionHasErrors('code');
        $this->postAs($userA, $a, 'farms', array_merge($this->payload('farms'), ['code' => $code]))->assertSessionHasErrors('code');
        $this->postAs($userB, $b, 'farms', array_merge($this->payload('farms'), ['code' => 'MINE-1']))->assertSessionHasNoErrors();
    }

    public function test_a_farm_can_keep_its_own_code_on_update(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->postAs($user, $account, 'farms', array_merge($this->payload('farms'), ['code' => 'KEEP-1']));
        $farm = $this->unscoped(fn () => Farm::query()->sole());

        $this->put("/farms/{$farm->id}", array_merge($this->payload('farms'), ['code' => 'KEEP-1', 'name' => 'Renamed']))->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $this->unscoped(fn () => $farm->fresh()->name));
    }

    public function test_a_farm_with_animals_flocks_or_batches_cannot_be_deleted_but_can_be_archived(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $w = $this->createWorld($user, $account);
        $this->inAccount($user, $account);
        $this->put("/animals/{$w['animals']}", array_merge($this->payload('animals', $w), ['farm_id' => $w['farms'], 'tag_number' => $this->unscoped(fn () => Animal::query()->find($w['animals'])->tag_number)]))->assertSessionHasNoErrors();

        $this->deleteJson("/farms/{$w['farms']}")->assertUnprocessable()->assertJsonPath('reasons.0', 'farm_has_animals');
        $this->put("/farms/{$w['farms']}", array_merge($this->payload('farms'), ['status' => 'archived']))->assertSessionHasNoErrors();
        $this->assertSame('archived', $this->unscoped(fn () => Farm::query()->find($w['farms'])->status->value));
    }

    public function test_an_empty_farm_can_be_deleted_and_the_deletion_is_audited(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->postAs($user, $account, 'farms', $this->payload('farms'));
        $farm = $this->unscoped(fn () => Farm::query()->sole());

        $this->delete("/farms/{$farm->id}")->assertRedirect('/farms');

        $this->assertSame(0, $this->unscoped(fn () => Farm::query()->count()));
        $this->assertSame($farm->id, AuditLog::query()->where('action', 'farms.deleted')->sole()->entity_id);
    }

    public function test_production_focus_is_set_replaced_removed_and_audited(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        [$species] = $this->unscoped(fn () => $this->reference());
        $this->postAs($user, $account, 'farms', $this->payload('farms'));
        $farm = $this->unscoped(fn () => Farm::query()->sole());

        $this->post("/farms/{$farm->id}/focus", ['species_id' => $species->id, 'modes' => ['dairy', 'breeding']])->assertSessionHasNoErrors();
        $this->assertSame('{dairy,breeding}', DB::table('farm_species_focus')->value('modes'));

        $this->post("/farms/{$farm->id}/focus", ['species_id' => $species->id, 'modes' => ['meat']])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('farm_species_focus')->count());
        $this->assertSame('{meat}', DB::table('farm_species_focus')->value('modes'));
        $this->get("/farms/{$farm->id}")->assertOk()->assertSee('Meat');

        $this->post("/farms/{$farm->id}/focus", ['species_id' => $species->id, 'modes' => ['flying']])->assertSessionHasErrors('modes.0');
        $this->post("/farms/{$farm->id}/focus", ['species_id' => $species->id])->assertSessionHasErrors('modes');
        $this->post("/farms/{$farm->id}/focus", ['species_id' => (string) Str::uuid(), 'modes' => ['dairy']])->assertSessionHasErrors('species_id');

        $this->delete("/farms/{$farm->id}/focus/{$species->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('farm_species_focus')->count());
        $this->assertSame(['farms.focus_set', 'farms.focus_removed'], AuditLog::query()->whereIn('action', ['farms.focus_set', 'farms.focus_removed'])->orderBy('id')->pluck('action')->unique()->values()->all());
    }

    public function test_production_focus_needs_edit_permission_and_stays_inside_the_account(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $userA = $this->farmManager($a);
        $this->postAs($userA, $a, 'farms', $this->payload('farms'));
        $farm = $this->unscoped(fn () => Farm::query()->sole());
        [$species] = $this->unscoped(fn () => $this->reference());

        $viewer = $this->memberOf($a, ['farms.view'], 'viewer');
        $this->inAccount($viewer, $a)->post("/farms/{$farm->id}/focus", ['species_id' => $species->id, 'modes' => ['dairy']])->assertForbidden();
        $this->inAccount($this->farmManager($b), $b)->post("/farms/{$farm->id}/focus", ['species_id' => $species->id, 'modes' => ['dairy']])->assertNotFound();
        $this->assertSame(0, DB::table('farm_species_focus')->count());
    }

    // ---- reference data -------------------------------------------------------------

    public function test_platform_users_manage_species_and_breeds_with_normalised_codes(): void
    {
        $platform = $this->platformUser();
        $this->actingAs($platform);

        $this->post('/platform/species', $this->payload('species'))->assertSessionHasNoErrors();
        $species = Species::query()->where('code', 'GOAT')->sole();

        $this->post('/platform/breeds', array_merge($this->payload('breeds'), ['species_id' => $species->id]))->assertSessionHasNoErrors();
        $this->assertSame('ALPINE', Breed::query()->sole()->code);

        $this->post('/platform/species', array_merge($this->payload('species'), ['code' => 'GOAT']))->assertSessionHasErrors('code');
        $this->post('/platform/breeds', ['species_id' => $species->id, 'code' => 'x'])->assertSessionHasErrors('name');
        $this->post('/platform/breeds', ['species_id' => (string) Str::uuid(), 'code' => 'y', 'name' => 'Y'])->assertSessionHasErrors('species_id');

        $this->put("/platform/species/{$species->id}", array_merge($this->payload('species'), ['name' => 'Goats']))->assertSessionHasNoErrors();
        $this->get('/platform/species')->assertOk()->assertSee('Goats');
        $this->get("/platform/species/{$species->id}")->assertOk()->assertSee('ALPINE');
        $this->assertGreaterThanOrEqual(3, AuditLog::query()->where('user_id', $platform->id)->count());
    }

    public function test_species_codes_and_names_are_unique_whatever_the_case(): void
    {
        $this->actingAs($this->platformUser());
        $cattle = Species::query()->create(['code' => 'cattle', 'name' => 'Cattle', 'sort_order' => 10]);
        Species::query()->create(['code' => 'goat', 'name' => 'Goats', 'sort_order' => 20]);

        foreach (['CATTLE', 'Cattle', 'cattle', ' cattle '] as $code) {
            $this->post('/platform/species', ['code' => $code, 'name' => 'Something new '.mt_rand(), 'sort_order' => 1])->assertSessionHasErrors('code');
        }

        foreach (['Cattle', 'cattle', ' CATTLE ', 'Goats'] as $name) {
            $this->post('/platform/species', ['code' => 'sheep'.mt_rand(), 'name' => $name, 'sort_order' => 1])->assertSessionHasErrors('name');
        }

        $this->assertSame(2, Species::query()->count(), 'nothing was created');
        $this->post('/platform/species', ['code' => 'sheep', 'name' => 'Sheep', 'sort_order' => 30])->assertSessionHasNoErrors();
        $this->assertSame(3, Species::query()->count());

        $this->put("/platform/species/{$cattle->id}", ['code' => 'cattle', 'name' => 'Cattle', 'sort_order' => 5, 'description' => 'edited'])->assertSessionHasNoErrors();
        $this->put("/platform/species/{$cattle->id}", ['code' => 'GOAT', 'name' => 'Cattle', 'sort_order' => 5])->assertSessionHasErrors('code');
    }

    public function test_species_and_breeds_in_use_are_protected(): void
    {
        $platform = $this->platformUser();
        [$species, $breed] = $this->unscoped(fn () => $this->reference());
        $this->animal($this->makeAccount());
        $this->actingAs($platform);

        $this->deleteJson("/platform/species/{$species->id}")->assertUnprocessable();
        $this->deleteJson("/platform/breeds/{$breed->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'breed_in_use');

        $other = Species::create(['code' => 'GOAT', 'name' => 'Goat']);
        $this->put("/platform/breeds/{$breed->id}", ['species_id' => $other->id, 'code' => $breed->code, 'name' => $breed->name])->assertSessionHasErrors(['species_id' => __('resources.errors.breed_in_use')]);

        $unused = Breed::create(['code' => 'BOER', 'name' => 'Boer', 'species_id' => $other->id]);
        $this->delete("/platform/breeds/{$unused->id}")->assertRedirect();
        $this->delete("/platform/species/{$other->id}")->assertRedirect();
        $this->assertNull(Species::query()->find($other->id));
    }

    public function test_account_members_can_select_reference_data_but_never_change_it(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->unscoped(fn () => $this->reference());

        $this->inAccount($user, $account)->get('/animals/create')->assertOk()->assertSee('Cattle')->assertSee('Friesian');
        $this->post('/platform/species', $this->payload('species'))->assertForbidden();
        $this->assertSame(1, Species::query()->count());
    }
}
