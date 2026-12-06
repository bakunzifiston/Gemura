<?php

namespace Tests\Feature\Farm;

use App\Models\AnimalBreeding;
use App\Models\AnimalWeight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class BreedingCalvingHealthWeightTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function setUpAccount(): array
    {
        $account = $this->makeAccount();

        return [$account, $this->farmManager($account), $this->animal($account), $this->animal($account, ['gender' => 'male'])];
    }

    public function test_only_active_females_can_be_bred_and_the_expected_calving_date_is_calculated(): void
    {
        [$account, $user, $cow, $bull] = $this->setUpAccount();
        $base = ['animal_id' => $cow->id, 'breeding_date' => '2026-01-10', 'method' => 'artificial_insemination', 'semen_code' => 'SC-9'];

        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['animal_id' => $bull->id]))->assertSessionHasErrors(['animal_id' => __('resources.errors.breeding_requires_female')]);

        $this->postAs($user, $account, 'animal-breeding', $base)->assertSessionHasNoErrors();
        $this->assertSame('2026-10-20', $this->unscoped(fn () => AnimalBreeding::query()->sole()->expected_calving_date->format('Y-m-d')), '2026-01-10 + 283 days');

        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['breeding_date' => '2026-02-01', 'expected_calving_date' => '2026-11-15']))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->unscoped(fn () => AnimalBreeding::query()->whereDate('expected_calving_date', '2026-11-15')->count()), 'an explicit date wins');

        $this->unscoped(fn () => $cow->update(['status' => 'sold']));
        $this->postAs($user, $account, 'animal-breeding', $base)->assertSessionHasErrors(['animal_id' => __('resources.errors.animal_not_active')]);
    }

    public function test_method_specific_requirements_and_bull_checks(): void
    {
        [$account, $user, $cow, $bull] = $this->setUpAccount();
        $base = ['animal_id' => $cow->id, 'breeding_date' => '2026-01-10'];

        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural']))->assertSessionHasErrors(['bull_name' => __('resources.errors.natural_requires_bull')]);
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_name' => 'Thunder']))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_animal_id' => $bull->id]))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'artificial_insemination']))->assertSessionHasErrors(['semen_code' => __('resources.errors.ai_requires_semen')]);
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_animal_id' => $cow->id]))->assertSessionHasErrors('bull_animal_id');
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_name' => 'T', 'heat_date' => '2026-01-20']))->assertSessionHasErrors(['heat_date' => __('resources.errors.heat_after_breeding')]);
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_name' => 'T', 'breeding_date' => now()->addDays(5)->format('Y-m-d')]))->assertSessionHasErrors('breeding_date');
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_name' => 'T', 'breeding_date' => '2020-01-01']))->assertSessionHasErrors('breeding_date');
        $this->postAs($user, $account, 'animal-breeding', array_merge($base, ['method' => 'natural', 'bull_name' => 'T', 'expected_calving_date' => '2025-12-01']))->assertSessionHasErrors('expected_calving_date');
    }

    public function test_calving_links_the_calf_to_its_mother(): void
    {
        [$account, $user, $cow] = $this->setUpAccount();
        $calf = $this->animal($account, ['date_of_birth' => '2026-02-01']);

        $this->postAs($user, $account, 'animal-calving', ['mother_id' => $cow->id, 'calving_date' => '2026-02-01', 'outcome' => 'live', 'calf_id' => $calf->id, 'weight_kg' => '32.5'])->assertSessionHasNoErrors();

        $this->assertSame($cow->id, $this->unscoped(fn () => $calf->fresh()->mother_id));
    }

    public function test_calving_rules(): void
    {
        [$account, $user, $cow, $bull] = $this->setUpAccount();
        $calf = $this->animal($account, ['date_of_birth' => '2026-02-01']);
        $other = $this->animal($account, ['date_of_birth' => '2020-01-01']);
        $adopted = $this->animal($account, ['mother_id' => $other->id, 'date_of_birth' => '2026-02-01']);
        $base = ['mother_id' => $cow->id, 'calving_date' => '2026-02-01', 'outcome' => 'live'];

        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['mother_id' => $bull->id]))->assertSessionHasErrors('mother_id');
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['outcome' => 'stillborn', 'calf_id' => $calf->id]))->assertSessionHasErrors(['calf_id' => __('resources.errors.calf_requires_live')]);
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['outcome' => 'stillborn']))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calf_id' => $cow->id]))->assertSessionHasErrors(['calf_id' => __('resources.errors.calf_is_mother')]);
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calf_id' => $adopted->id]))->assertSessionHasErrors(['calf_id' => __('resources.errors.calf_has_other_mother')]);
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calving_date' => now()->addDay()->format('Y-m-d')]))->assertSessionHasErrors('calving_date');
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calving_date' => '2021-12-31']))->assertSessionHasErrors('calving_date');

        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calf_id' => $calf->id]))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animal-calving', array_merge($base, ['calf_id' => $calf->id, 'calving_date' => '2026-03-01']))->assertSessionHasErrors(['calf_id' => __('resources.errors.calf_already_linked')]);
    }

    public function test_health_records_validate_dates_and_cost(): void
    {
        [$account, $user, $cow] = $this->setUpAccount();
        $base = ['animal_id' => $cow->id, 'event_type' => 'treatment', 'event_date' => '2026-03-01T08:00', 'description' => 'Mastitis'];

        $this->postAs($user, $account, 'animal-health', $base)->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'animal-health', array_merge($base, ['next_due_date' => '2026-02-01T08:00']))->assertSessionHasErrors(['next_due_date' => __('resources.errors.next_due_before_event')]);
        $this->postAs($user, $account, 'animal-health', array_merge($base, ['event_date' => '2021-01-01T08:00']))->assertSessionHasErrors(['event_date' => __('resources.errors.before_birth')]);
        $this->postAs($user, $account, 'animal-health', array_merge($base, ['cost' => '-1']))->assertSessionHasErrors('cost');
        $this->postAs($user, $account, 'animal-health', array_merge($base, ['event_type' => 'magic']))->assertSessionHasErrors('event_type');
        $this->postAs($user, $account, 'animal-health', array_merge($base, ['description' => '']))->assertSessionHasErrors('description');
    }

    public function test_weights_report_the_change_since_the_previous_weighing_and_validate_input(): void
    {
        [$account, $user, $cow] = $this->setUpAccount();

        foreach ([['2026-01-01T08:00', '400'], ['2026-02-01T08:00', '425.5'], ['2026-03-01T08:00', '420']] as [$at, $kg]) {
            $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => $kg, 'recorded_at' => $at])->assertSessionHasNoErrors();
        }

        $rows = collect($this->getJson('/animal-weights')->json('data'))->keyBy(fn ($r) => substr($r['recorded_at'], 0, 10));
        $this->assertNull($rows['2026-01-01']['change_kg']);
        $this->assertEquals(25.5, $rows['2026-02-01']['change_kg']);
        $this->assertEquals(-5.5, $rows['2026-03-01']['change_kg']);

        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '0', 'recorded_at' => '2026-03-01T08:00'])->assertSessionHasErrors('weight_kg');
        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '5000', 'recorded_at' => '2026-03-01T08:00'])->assertSessionHasErrors('weight_kg');
        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '300.123', 'recorded_at' => '2026-03-01T08:00'])->assertSessionHasErrors('weight_kg');
        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '300', 'recorded_at' => '2021-01-01T08:00'])->assertSessionHasErrors(['recorded_at' => __('resources.errors.before_birth')]);
        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '300', 'recorded_at' => now()->addDays(3)->format('Y-m-d\TH:i')])->assertSessionHasErrors('recorded_at');
    }

    public function test_the_animals_parent_cannot_be_changed_on_a_child_record(): void
    {
        [$account, $user, $cow] = $this->setUpAccount();
        $other = $this->animal($account);
        $this->postAs($user, $account, 'animal-weights', ['animal_id' => $cow->id, 'weight_kg' => '300', 'recorded_at' => '2026-01-01T08:00']);
        $id = $this->unscoped(fn () => AnimalWeight::query()->sole()->id);

        $this->put("/animal-weights/{$id}", ['animal_id' => $other->id, 'weight_kg' => '310', 'recorded_at' => '2026-01-01T08:00'])->assertSessionHasNoErrors();

        $this->assertSame($cow->id, $this->unscoped(fn () => AnimalWeight::query()->sole()->animal_id));
    }
}
