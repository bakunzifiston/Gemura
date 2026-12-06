<?php

namespace Tests\Feature\Farm;

use App\Models\FlockDailyRecord;
use App\Models\FlockMovement;
use App\Models\PoultryFlock;
use App\Services\Farm\FlockBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * The flock head count is a ledger: it can never become negative on any day, and
 * current_head_count always equals the ledger.
 */
class PoultryBalanceTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function flock(int $opening = 0, string $started = '2026-01-01'): array
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->postAs($user, $account, 'poultry', ['name' => 'F', 'started_at' => $started, 'opening_head_count' => $opening, 'status' => 'active'])->assertSessionHasNoErrors();
        $flock = $this->unscoped(fn () => PoultryFlock::query()->sole());

        return [$account, $user, $flock];
    }

    private function current(PoultryFlock $flock): int
    {
        return $this->unscoped(fn () => PoultryFlock::query()->findOrFail($flock->id)->current_head_count);
    }

    private function move($user, $account, $flock, string $date, string $type, int $qty)
    {
        return $this->postAs($user, $account, 'flock-movements', ['flock_id' => $flock->id, 'movement_date' => $date, 'type' => $type, 'quantity' => $qty]);
    }

    private function record($user, $account, $flock, string $date, int $dead, int $eggs = 0)
    {
        return $this->postAs($user, $account, 'flock-records', ['flock_id' => $flock->id, 'record_date' => $date, 'mortality_count' => $dead, 'eggs_collected' => $eggs]);
    }

    public function test_a_new_flock_starts_at_its_opening_head_count_and_the_balance_cannot_be_edited(): void
    {
        [$account, $user, $flock] = $this->flock(100);
        $this->assertSame(100, $this->current($flock));

        $this->put("/poultry/{$flock->id}", ['name' => 'F', 'started_at' => '2026-01-01', 'status' => 'active', 'current_head_count' => 5, 'opening_head_count' => 7])->assertSessionHasNoErrors();

        $fresh = $this->unscoped(fn () => PoultryFlock::query()->find($flock->id));
        $this->assertSame(100, $fresh->current_head_count);
        $this->assertSame(100, $fresh->opening_head_count);
    }

    public function test_movements_and_mortality_update_the_balance(): void
    {
        [$account, $user, $flock] = $this->flock(100);

        $this->move($user, $account, $flock, '2026-01-02', 'intake', 50)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-03', 'sale', 30)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-04', 'transfer_out', 10)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-05', 'transfer_in', 5)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-06', 'adjustment', -2)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-07', 'adjustment', 1)->assertSessionHasNoErrors();
        $this->record($user, $account, $flock, '2026-01-08', 4, 90)->assertSessionHasNoErrors();

        $this->assertSame(100 + 50 - 30 - 10 + 5 - 2 + 1 - 4, $this->current($flock));
    }

    public function test_the_balance_can_never_go_negative(): void
    {
        [$account, $user, $flock] = $this->flock(10);

        $this->move($user, $account, $flock, '2026-01-02', 'sale', 11)->assertSessionHasErrors('quantity');
        $this->move($user, $account, $flock, '2026-01-02', 'adjustment', -11)->assertSessionHasErrors('quantity');
        $this->record($user, $account, $flock, '2026-01-02', 11)->assertSessionHasErrors('mortality_count');
        $this->assertSame(10, $this->current($flock));
        $this->assertSame(0, $this->unscoped(fn () => FlockMovement::query()->count() + FlockDailyRecord::query()->count()), 'rejected writes are rolled back');

        $this->move($user, $account, $flock, '2026-01-02', 'sale', 10)->assertSessionHasNoErrors();
        $this->record($user, $account, $flock, '2026-01-03', 1)->assertSessionHasErrors('mortality_count');
        $this->assertSame(0, $this->current($flock));
    }

    public function test_a_backdated_change_that_would_make_a_later_day_negative_is_rejected(): void
    {
        [$account, $user, $flock] = $this->flock(0);
        $this->move($user, $account, $flock, '2026-01-02', 'intake', 10)->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-10', 'sale', 8)->assertSessionHasNoErrors();

        // Selling 5 on day 5 leaves 5 that day, but day 10's sale of 8 would then be impossible.
        $this->move($user, $account, $flock, '2026-01-05', 'sale', 5)->assertSessionHasErrors('quantity');
        $this->assertSame(2, $this->current($flock));
        $this->assertSame(2, $this->unscoped(fn () => FlockMovement::query()->count()));
    }

    public function test_removing_or_shrinking_history_that_funds_later_events_is_rejected(): void
    {
        [$account, $user, $flock] = $this->flock(0);
        $this->move($user, $account, $flock, '2026-01-02', 'intake', 10);
        $this->move($user, $account, $flock, '2026-01-10', 'sale', 8);
        $intake = $this->unscoped(fn () => FlockMovement::query()->where('type', 'intake')->sole());

        $this->delete("/flock-movements/{$intake->id}")->assertRedirect()->assertSessionHas('error');
        $this->put("/flock-movements/{$intake->id}", ['movement_date' => '2026-01-02', 'type' => 'intake', 'quantity' => 5])->assertSessionHasErrors('quantity');

        $this->assertSame(2, $this->current($flock));
        $this->assertNotNull($this->unscoped(fn () => FlockMovement::query()->find($intake->id)));

        $this->put("/flock-movements/{$intake->id}", ['movement_date' => '2026-01-02', 'type' => 'intake', 'quantity' => 12])->assertSessionHasNoErrors();
        $this->assertSame(4, $this->current($flock));
    }

    public function test_deleting_a_record_restores_the_balance(): void
    {
        [$account, $user, $flock] = $this->flock(10);
        $this->record($user, $account, $flock, '2026-01-02', 3);
        $this->assertSame(7, $this->current($flock));

        $this->delete('/flock-records/'.$this->unscoped(fn () => FlockDailyRecord::query()->sole()->id))->assertRedirect()->assertSessionMissing('error');

        $this->assertSame(10, $this->current($flock));
    }

    public function test_quantity_rules_by_type(): void
    {
        [$account, $user, $flock] = $this->flock(10);

        $this->move($user, $account, $flock, '2026-01-02', 'intake', 0)->assertSessionHasErrors('quantity');
        $this->move($user, $account, $flock, '2026-01-02', 'adjustment', 0)->assertSessionHasErrors('quantity');
        $this->move($user, $account, $flock, '2026-01-02', 'intake', -3)->assertSessionHasErrors('quantity');
        $this->move($user, $account, $flock, '2026-01-02', 'sale', -3)->assertSessionHasErrors('quantity');
        $this->move($user, $account, $flock, '2026-01-02', 'bogus', 3)->assertSessionHasErrors('type');
        $this->assertSame(10, $this->current($flock));
    }

    public function test_dates_must_fall_between_the_start_date_and_today(): void
    {
        [$account, $user, $flock] = $this->flock(10, '2026-01-10');

        $this->move($user, $account, $flock, '2026-01-09', 'intake', 1)->assertSessionHasErrors('movement_date');
        $this->move($user, $account, $flock, now()->addDay()->format('Y-m-d'), 'intake', 1)->assertSessionHasErrors('movement_date');
        $this->record($user, $account, $flock, '2026-01-09', 0)->assertSessionHasErrors('record_date');
        $this->record($user, $account, $flock, '2026-01-10', 0)->assertSessionHasNoErrors();
    }

    public function test_one_daily_record_per_flock_and_date(): void
    {
        [$account, $user, $flock] = $this->flock(10);

        $this->record($user, $account, $flock, '2026-01-05', 1)->assertSessionHasNoErrors();
        $this->record($user, $account, $flock, '2026-01-05', 1)->assertSessionHasErrors(['record_date' => __('resources.errors.duplicate_record')]);

        $this->record($user, $account, $flock, '2026-01-06', 1)->assertSessionHasNoErrors();
        $second = $this->unscoped(fn () => FlockDailyRecord::query()->whereDate('record_date', '2026-01-06')->sole());
        $this->put("/flock-records/{$second->id}", ['record_date' => '2026-01-05', 'mortality_count' => 1])->assertSessionHasErrors('record_date');
        $this->put("/flock-records/{$second->id}", ['record_date' => '2026-01-06', 'mortality_count' => 2, 'eggs_collected' => 10])->assertSessionHasNoErrors();
        $this->assertSame(7, $this->current($flock));
    }

    public function test_inactive_flocks_accept_no_new_events_and_flocks_with_history_cannot_be_deleted(): void
    {
        [$account, $user, $flock] = $this->flock(10);
        $this->record($user, $account, $flock, '2026-01-05', 1);

        $this->delete("/poultry/{$flock->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertNotNull($this->unscoped(fn () => PoultryFlock::query()->find($flock->id)));

        $this->put("/poultry/{$flock->id}", ['name' => 'F', 'started_at' => '2026-01-01', 'status' => 'closed'])->assertSessionHasNoErrors();
        $this->move($user, $account, $flock, '2026-01-06', 'intake', 5)->assertSessionHasErrors(['flock_id' => __('resources.errors.flock_not_active')]);
        $this->record($user, $account, $flock, '2026-01-07', 0)->assertSessionHasErrors('flock_id');
    }

    public function test_start_date_cannot_move_past_existing_history(): void
    {
        [$account, $user, $flock] = $this->flock(10);
        $this->record($user, $account, $flock, '2026-01-05', 1);

        $this->put("/poultry/{$flock->id}", ['name' => 'F', 'started_at' => '2026-01-06', 'status' => 'active'])->assertSessionHasErrors(['started_at' => __('resources.errors.started_after_history')]);
        $this->put("/poultry/{$flock->id}", ['name' => 'F', 'started_at' => '2026-01-04', 'status' => 'active'])->assertSessionHasNoErrors();
    }

    public function test_a_flock_without_history_can_be_deleted(): void
    {
        [$account, $user, $flock] = $this->flock(10);

        $this->delete("/poultry/{$flock->id}")->assertRedirect('/poultry');
        $this->assertNull($this->unscoped(fn () => PoultryFlock::query()->find($flock->id)));
    }

    public function test_ledger_is_consistent_after_a_long_random_sequence(): void
    {
        [$account, $user, $flock] = $this->flock(500);
        mt_srand(42);
        $types = ['intake', 'sale', 'transfer_in', 'transfer_out', 'adjustment'];

        for ($day = 1; $day <= 40; $day++) {
            $date = now()->subDays(60 - $day)->format('Y-m-d');
            $this->move($user, $account, $flock, $date, $types[mt_rand(0, 4)], mt_rand(1, 40));
            $this->record($user, $account, $flock, $date, mt_rand(0, 6), mt_rand(0, 300));
        }

        $expected = 500;
        $this->unscoped(function () use (&$expected, $flock) {
            foreach (FlockMovement::query()->where('flock_id', $flock->id)->get() as $m) {
                $expected += FlockBalanceService::delta($m->type, $m->quantity);
            }
            $expected -= (int) FlockDailyRecord::query()->where('flock_id', $flock->id)->sum('mortality_count');
        });

        $this->assertSame($expected, $this->current($flock));
        $this->assertGreaterThanOrEqual(0, $expected);
    }

    public function test_the_flock_page_shows_the_balance_and_chart_data(): void
    {
        [$account, $user, $flock] = $this->flock(100);
        $this->record($user, $account, $flock, '2026-01-05', 2, 80);

        $this->get("/poultry/{$flock->id}")->assertOk()->assertSee('98')->assertSee('data-chart', false);
    }
}
