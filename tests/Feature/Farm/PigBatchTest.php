<?php

namespace Tests\Feature\Farm;

use App\Models\AuditLog;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Models\PigFarrowing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class PigBatchTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function batch(int $opening = 20): array
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->postAs($user, $account, 'pigs', ['name' => 'B1', 'started_at' => '2026-01-01', 'opening_head_count' => $opening, 'status' => 'active'])->assertSessionHasNoErrors();

        return [$account, $user, $this->unscoped(fn () => PigBatch::query()->sole())];
    }

    private function weigh($user, $account, $batch, array $extra = [])
    {
        return $this->postAs($user, $account, 'pig-weights', array_merge(['batch_id' => $batch->id, 'weighed_date' => '2026-02-01', 'avg_weight_kg' => '45', 'animals_weighed' => 10], $extra));
    }

    public function test_a_batch_starts_at_its_opening_count_and_opening_is_immutable(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $this->assertSame(20, $batch->current_head_count);
        $this->assertMatchesRegularExpression('/^PB-[A-Z0-9]{6}$/', $batch->code);

        $this->put("/pigs/{$batch->id}", ['name' => 'B1', 'started_at' => '2026-01-01', 'status' => 'active', 'opening_head_count' => 99, 'current_head_count' => 99])->assertSessionHasNoErrors();

        $fresh = $this->unscoped(fn () => PigBatch::query()->find($batch->id));
        $this->assertSame([20, 20], [$fresh->opening_head_count, $fresh->current_head_count]);
    }

    public function test_head_count_changes_only_through_reasoned_audited_adjustments(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $this->inAccount($user, $account);

        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => 17, 'reason' => 'Three died of illness'])->assertSessionHasNoErrors();
        $this->assertSame(17, $this->unscoped(fn () => $batch->fresh()->current_head_count));

        $log = AuditLog::query()->where('action', 'pigs.head_count_adjusted')->sole();
        $this->assertEquals(['before' => 20, 'after' => 17, 'reason' => 'Three died of illness'], $log->changes);

        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => 15])->assertSessionHasErrors('reason');
        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => 15, 'reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => -1, 'reason' => 'negative attempt'])->assertSessionHasErrors('new_count');
        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => 'many', 'reason' => 'not a number'])->assertSessionHasErrors('new_count');
        $this->assertSame(17, $this->unscoped(fn () => $batch->fresh()->current_head_count));
    }

    public function test_adjustments_need_edit_permission_and_an_active_batch_in_the_users_account(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $viewer = $this->memberOf($account, ['pigs.view'], 'viewer');
        $this->inAccount($viewer, $account)->post("/pigs/{$batch->id}/adjust", ['new_count' => 1, 'reason' => 'sneaky change'])->assertForbidden();

        $stranger = $this->makeAccount();
        $this->inAccount($this->farmManager($stranger), $stranger)->post("/pigs/{$batch->id}/adjust", ['new_count' => 1, 'reason' => 'cross account'])->assertNotFound();

        $this->inAccount($user, $account)->put("/pigs/{$batch->id}", ['name' => 'B1', 'started_at' => '2026-01-01', 'status' => 'closed']);
        $this->post("/pigs/{$batch->id}/adjust", ['new_count' => 5, 'reason' => 'closed batch'])->assertSessionHasErrors(['new_count' => __('resources.errors.batch_not_active')]);
        $this->assertSame(20, $this->unscoped(fn () => $batch->fresh()->current_head_count));
    }

    public function test_weighings_validate_consistency_and_suggest_a_weight_band(): void
    {
        [$account, $user, $batch] = $this->batch(20);

        $this->weigh($user, $account, $batch)->assertSessionHasNoErrors();
        $this->assertSame('30–60 kg', $this->unscoped(fn () => PigBatchWeight::query()->sole()->weight_band));

        $this->weigh($user, $account, $batch, ['weighed_date' => '2026-02-02', 'avg_weight_kg' => '95'])->assertSessionHasNoErrors();
        $this->weigh($user, $account, $batch, ['weighed_date' => '2026-02-03', 'avg_weight_kg' => '12', 'weight_band' => 'Custom'])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['30–60 kg', '≥ 90 kg', 'Custom'], $this->unscoped(fn () => PigBatchWeight::query()->pluck('weight_band')->all()));

        $this->weigh($user, $account, $batch, ['weighed_date' => '2026-02-04', 'min_weight_kg' => '50', 'max_weight_kg' => '60'])->assertSessionHasErrors(['avg_weight_kg' => __('resources.errors.weights_inconsistent')]);
        $this->weigh($user, $account, $batch, ['weighed_date' => '2026-02-04', 'min_weight_kg' => '30', 'max_weight_kg' => '40'])->assertSessionHasErrors('avg_weight_kg');
        $this->weigh($user, $account, $batch, ['weighed_date' => '2026-02-04', 'min_weight_kg' => '40', 'max_weight_kg' => '50'])->assertSessionHasNoErrors();
    }

    public function test_weighing_limits_dates_and_duplicates(): void
    {
        [$account, $user, $batch] = $this->batch(20);

        $this->weigh($user, $account, $batch, ['animals_weighed' => 21])->assertSessionHasErrors(['animals_weighed' => __('resources.errors.weighed_exceeds_batch')]);
        $this->weigh($user, $account, $batch, ['animals_weighed' => 0])->assertSessionHasErrors('animals_weighed');
        $this->weigh($user, $account, $batch, ['weighed_date' => '2025-12-31'])->assertSessionHasErrors('weighed_date');
        $this->weigh($user, $account, $batch, ['weighed_date' => now()->addDay()->format('Y-m-d')])->assertSessionHasErrors('weighed_date');
        $this->weigh($user, $account, $batch, ['avg_weight_kg' => '0'])->assertSessionHasErrors('avg_weight_kg');
        $this->weigh($user, $account, $batch)->assertSessionHasNoErrors();
        $this->weigh($user, $account, $batch)->assertSessionHasErrors(['weighed_date' => __('resources.errors.duplicate_record')]);
    }

    public function test_farrowing_rules(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $sow = $this->animal($account, ['date_of_birth' => '2024-01-01']);
        $boar = $this->animal($account, ['gender' => 'male']);
        $base = ['farrowing_date' => '2026-03-01', 'live_born' => 11, 'stillborn' => 1, 'mummified' => 2, 'pig_batch_id' => $batch->id];

        $this->postAs($user, $account, 'pig-farrowings', array_merge($base, ['sow_animal_id' => $sow->id]))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'pig-farrowings', array_merge($base, ['sow_animal_id' => $boar->id]))->assertSessionHasErrors('sow_animal_id');
        $this->postAs($user, $account, 'pig-farrowings', array_merge($base, ['sow_animal_id' => $sow->id, 'farrowing_date' => '2023-12-31']))->assertSessionHasErrors('farrowing_date');
        $this->postAs($user, $account, 'pig-farrowings', array_merge($base, ['farrowing_date' => now()->addDay()->format('Y-m-d')]))->assertSessionHasErrors('farrowing_date');
        $this->postAs($user, $account, 'pig-farrowings', array_merge($base, ['live_born' => -1]))->assertSessionHasErrors('live_born');
        $this->postAs($user, $account, 'pig-farrowings', ['farrowing_date' => '2026-03-02'])->assertSessionHasNoErrors();

        $bare = $this->unscoped(fn () => PigFarrowing::query()->whereDate('farrowing_date', '2026-03-02')->sole());
        $this->assertSame([0, 0, 0], [$bare->live_born, $bare->stillborn, $bare->mummified], 'omitted counts are stored as zero');
        $this->assertSame($account->id, $this->unscoped(fn () => PigFarrowing::query()->first()->account_id));
    }

    public function test_batches_with_history_cannot_be_deleted_and_start_date_is_protected(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $this->weigh($user, $account, $batch);

        $this->delete("/pigs/{$batch->id}")->assertRedirect()->assertSessionHas('error');
        $this->put("/pigs/{$batch->id}", ['name' => 'B1', 'started_at' => '2026-03-01', 'status' => 'active'])->assertSessionHasErrors('started_at');
        $this->assertNotNull($this->unscoped(fn () => PigBatch::query()->find($batch->id)));
    }

    public function test_the_batch_page_renders_trend_and_adjustment_form(): void
    {
        [$account, $user, $batch] = $this->batch(20);
        $this->weigh($user, $account, $batch);

        $this->get("/pigs/{$batch->id}")->assertOk()->assertSee('data-chart', false)->assertSee('Adjust head count');
    }
}
