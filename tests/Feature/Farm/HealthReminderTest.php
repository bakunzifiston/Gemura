<?php

namespace Tests\Feature\Farm;

use App\Authorization\ActiveAccountContext;
use App\Models\AnimalHealth;
use App\Models\Notification;
use App\Services\Farm\HealthReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class HealthReminderTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function health($animal, string $type, string $eventDate, ?string $due): AnimalHealth
    {
        return $this->unscoped(function () use ($animal, $type, $eventDate, $due) {
            $record = (new AnimalHealth)->forceFill([
                'animal_id' => $animal->id, 'event_type' => $type, 'event_date' => $eventDate, 'description' => 'x', 'next_due_date' => $due,
            ]);
            $record->save();

            return $record;
        });
    }

    public function test_open_reminders_include_overdue_and_upcoming_but_not_distant_or_completed_ones(): void
    {
        $account = $this->makeAccount();
        $cow = $this->animal($account);
        $this->health($cow, 'vaccination', '2026-01-01', now()->subDays(3)->format('Y-m-d H:i'));       // overdue
        $this->health($cow, 'deworming', '2026-01-01', now()->addDays(2)->format('Y-m-d H:i'));         // upcoming
        $this->health($cow, 'treatment', '2026-01-01', now()->addDays(30)->format('Y-m-d H:i'));        // distant
        $this->health($cow, 'examination', '2026-01-01', null);                                          // none
        $this->health($cow, 'surgery', '2026-01-01', now()->subDays(1)->format('Y-m-d H:i'));           // done: later surgery exists
        $this->health($cow, 'surgery', '2026-02-01', null);

        $open = app(ActiveAccountContext::class)->runAs($account->id, fn () => app(HealthReminderService::class)->open(7));

        $this->assertEqualsCanonicalizing(['vaccination', 'deworming'], $open->map(fn ($h) => $h->event_type->value)->all());
        $this->assertSame('vaccination', $open->first()->event_type->value, 'sorted by due date, overdue first');
    }

    public function test_notifications_go_to_members_who_may_view_animals_exactly_once(): void
    {
        $account = $this->makeAccount();
        $cow = $this->animal($account);
        $this->health($cow, 'vaccination', '2026-01-01', now()->addDay()->format('Y-m-d H:i'));
        $vet = $this->memberOf($account, ['animals.view'], 'vet');
        $clerk = $this->memberOf($account, ['farms.view'], 'clerk');

        $this->artisan('gemura:health:reminders')->expectsOutputToContain('Created 1 notification')->assertSuccessful();
        $this->artisan('gemura:health:reminders')->expectsOutputToContain('Created 0 notification')->assertSuccessful();

        $this->assertSame(1, Notification::withoutGlobalScopes()->where('user_id', $vet->id)->count());
        $this->assertSame(0, Notification::withoutGlobalScopes()->where('user_id', $clerk->id)->count());
        $note = Notification::withoutGlobalScopes()->where('user_id', $vet->id)->sole();
        $this->assertStringContainsString($cow->tag_number, $note->message);
        $this->assertSame('info', $note->type->value);
        $this->assertSame('unread', $note->status->value);
    }

    public function test_overdue_reminders_are_warnings_and_inactive_memberships_receive_nothing(): void
    {
        $account = $this->makeAccount();
        $cow = $this->animal($account);
        $this->health($cow, 'vaccination', '2026-01-01', now()->subDays(2)->format('Y-m-d H:i'));
        $active = $this->memberOf($account, ['animals.view'], 'a');
        $lapsed = $this->memberOf($account, ['animals.view'], 'b');
        DB::table('account_memberships')->where('user_id', $lapsed->id)->update(['status' => 'inactive']);

        $this->artisan('gemura:health:reminders')->assertSuccessful();

        $this->assertSame('warning', Notification::withoutGlobalScopes()->where('user_id', $active->id)->sole()->type->value);
        $this->assertSame(0, Notification::withoutGlobalScopes()->where('user_id', $lapsed->id)->count());
    }

    public function test_reminders_never_cross_accounts(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $this->health($this->animal($b), 'vaccination', '2026-01-01', now()->addDay()->format('Y-m-d H:i'));
        $userA = $this->memberOf($a, ['animals.view'], 'a');

        $this->artisan('gemura:health:reminders')->assertSuccessful();
        $this->assertSame(0, Notification::withoutGlobalScopes()->where('user_id', $userA->id)->count());

        $this->inAccount($userA, $a)->get('/')->assertOk()->assertDontSee(__('home.due_title'));
    }

    public function test_the_overview_lists_due_treatments_with_links(): void
    {
        $account = $this->makeAccount();
        $cow = $this->animal($account, ['tag_number' => 'DUE-1']);
        $record = $this->health($cow, 'vaccination', '2026-01-01', now()->subDay()->format('Y-m-d H:i'));
        $user = $this->memberOf($account, ['animals.view'], 'v');

        $this->inAccount($user, $account)->get('/')->assertOk()
            ->assertSee(__('dashboard.lists.health'))->assertSee('DUE-1')->assertSee(__('home.overdue'))
            ->assertSee(route('animal-health.show', $record->id), false);
    }

    public function test_the_command_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('gemura:health:reminders')->assertSuccessful();
    }
}
