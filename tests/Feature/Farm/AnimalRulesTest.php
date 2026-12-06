<?php

namespace Tests\Feature\Farm;

use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Breed;
use App\Models\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class AnimalRulesTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function setUpAccount(): array
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        [$species, $breed] = $this->unscoped(fn () => $this->reference());

        return [$account, $user, ['species' => $species->id, 'breed' => $breed->id]];
    }

    public function test_a_unique_tag_is_generated_when_none_is_given(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $payload = $this->payload('animals', $w);

        $this->postAs($user, $account, 'animals', $payload)->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animals', $payload)->assertSessionHasNoErrors();

        $tags = $this->unscoped(fn () => Animal::query()->pluck('tag_number')->all());
        $this->assertCount(2, array_unique($tags));
        $this->assertMatchesRegularExpression('/^CAT-\d{4}-\d{4}$/', $tags[0]);
    }

    public function test_tags_are_unique_within_an_account_but_may_repeat_across_accounts(): void
    {
        [$a, $userA, $w] = $this->setUpAccount();
        $b = $this->makeAccount();
        $userB = $this->farmManager($b);
        $payload = array_merge($this->payload('animals', $w), ['tag_number' => 'RW-001']);

        $this->postAs($userA, $a, 'animals', $payload)->assertSessionHasNoErrors();
        $this->postAs($userA, $a, 'animals', $payload)->assertSessionHasErrors('tag_number');
        $this->postAs($userB, $b, 'animals', $payload)->assertSessionHasNoErrors();
    }

    public function test_breed_must_belong_to_the_selected_species(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $other = $this->unscoped(fn () => Species::create(['code' => 'GOAT', 'name' => 'Goat']));
        $goatBreed = $this->unscoped(fn () => Breed::create(['code' => 'BOER', 'name' => 'Boer', 'species_id' => $other->id]));

        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['breed_id' => $goatBreed->id]))
            ->assertSessionHasErrors(['breed_id' => __('resources.errors.breed_species_mismatch')]);
        $this->assertSame(0, $this->unscoped(fn () => Animal::query()->count()));
    }

    public function test_parentage_rules(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $cow = $this->animal($account, ['date_of_birth' => '2018-01-01']);
        $bull = $this->animal($account, ['gender' => 'male', 'date_of_birth' => '2018-01-01']);
        $young = $this->animal($account, ['date_of_birth' => '2025-01-01']);
        $goat = $this->unscoped(fn () => Species::create(['code' => 'GOAT', 'name' => 'Goat']));
        $nanny = $this->animal($account, ['species_id' => $goat->id, 'breed_id' => Breed::create(['code' => 'BOER', 'name' => 'Boer', 'species_id' => $goat->id])->id]);
        $base = array_merge($this->payload('animals', $w), ['date_of_birth' => '2024-06-01']);

        $this->postAs($user, $account, 'animals', array_merge($base, ['mother_id' => $cow->id, 'father_id' => $bull->id]))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animals', array_merge($base, ['mother_id' => $bull->id]))->assertSessionHasErrors(['mother_id' => __('resources.errors.parent_wrong_gender')]);
        $this->postAs($user, $account, 'animals', array_merge($base, ['father_id' => $cow->id]))->assertSessionHasErrors(['father_id' => __('resources.errors.parent_wrong_gender')]);
        $this->postAs($user, $account, 'animals', array_merge($base, ['mother_id' => $young->id]))->assertSessionHasErrors(['mother_id' => __('resources.errors.parent_not_older')]);
        $this->postAs($user, $account, 'animals', array_merge($base, ['mother_id' => $nanny->id]))->assertSessionHasErrors(['mother_id' => __('resources.errors.parent_species_mismatch')]);

        $this->put("/animals/{$cow->id}", array_merge($this->payload('animals', $w), ['tag_number' => $cow->tag_number, 'date_of_birth' => '2018-01-01', 'mother_id' => $cow->id]))
            ->assertSessionHasErrors(['mother_id' => __('resources.errors.parent_is_self')]);
    }

    public function test_dates_cannot_be_in_the_future_and_purchase_cannot_precede_birth(): void
    {
        [$account, $user, $w] = $this->setUpAccount();

        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['date_of_birth' => now()->addDays(3)->format('Y-m-d')]))->assertSessionHasErrors('date_of_birth');
        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['purchase_date' => '2021-01-01']))->assertSessionHasErrors(['purchase_date' => __('resources.errors.purchase_before_birth')]);
        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['purchase_price' => '-5']))->assertSessionHasErrors('purchase_price');
        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['purchase_price' => '123456789012']))->assertSessionHasErrors('purchase_price');
    }

    public function test_sex_and_species_are_locked_once_the_animal_has_offspring(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $cow = $this->animal($account, ['date_of_birth' => '2018-01-01']);
        $this->animal($account, ['mother_id' => $cow->id, 'date_of_birth' => '2023-01-01']);

        $this->inAccount($user, $account)->put("/animals/{$cow->id}", array_merge($this->payload('animals', $w), ['tag_number' => $cow->tag_number, 'date_of_birth' => '2018-01-01', 'gender' => 'male']))
            ->assertSessionHasErrors(['gender' => __('resources.errors.gender_species_locked')]);

        // Unrelated edits are fine.
        $this->put("/animals/{$cow->id}", array_merge($this->payload('animals', $w), ['tag_number' => $cow->tag_number, 'date_of_birth' => '2018-01-01', 'name' => 'Renamed']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $this->unscoped(fn () => $cow->fresh()->name));
    }

    public function test_deletion_is_blocked_while_history_depends_on_the_animal(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $world = $this->createWorld($user, $account);

        $this->inAccount($user, $account)->delete("/animals/{$world['animals']}")->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, $this->unscoped(fn () => Animal::query()->count()));

        $clean = $this->animal($account);
        $this->delete("/animals/{$clean->id}")->assertRedirect('/animals');
        $this->assertNull($this->unscoped(fn () => Animal::query()->find($clean->id)));
        $this->assertSame(1, AuditLog::query()->where('action', 'animals.deleted')->count());

        $this->deleteJson("/animals/{$world['animals']}")->assertUnprocessable()->assertJsonPath('reasons.0', 'animal_has_history');
    }

    public function test_audit_trail_records_before_and_after_values(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['tag_number' => 'AUD-1', 'name' => 'Before']));
        $animal = $this->unscoped(fn () => Animal::query()->where('tag_number', 'AUD-1')->firstOrFail());

        $this->put("/animals/{$animal->id}", array_merge($this->payload('animals', $w), ['tag_number' => 'AUD-1', 'name' => 'After']));

        $log = AuditLog::query()->where('action', 'animals.updated')->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($animal->id, $log->entity_id);
        $this->assertSame('Before', $log->changes['before']['name']);
        $this->assertSame('After', $log->changes['after']['name']);
        $this->assertSame($user->id, $this->unscoped(fn () => $animal->fresh()->created_by));
    }

    public function test_mass_assignment_cannot_move_a_record_to_another_account(): void
    {
        [$account, $user, $w] = $this->setUpAccount();
        $other = $this->makeAccount();

        $this->postAs($user, $account, 'animals', array_merge($this->payload('animals', $w), ['tag_number' => 'MA-1', 'account_id' => $other->id, 'created_by' => 'x']));

        $animal = $this->unscoped(fn () => Animal::query()->where('tag_number', 'MA-1')->firstOrFail());
        $this->assertSame($account->id, $animal->account_id);
        $this->assertSame($user->id, $animal->created_by);
    }
}
