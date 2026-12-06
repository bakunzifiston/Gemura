<?php

namespace App\Services\Farm;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\AnimalHealth;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Treatment reminders. A schedule entry is a health record with next_due_date; it counts
 * as done once a LATER record of the same type exists for the same animal (the schema has
 * no explicit completion flag).
 */
class HealthReminderService
{
    public function __construct(
        private readonly ActiveAccountContext $context,
        private readonly PermissionService $permissions,
    ) {}

    /**
     * Open reminders of the active account due within $days (overdue ones included).
     *
     * @return Collection<int, AnimalHealth>
     */
    public function open(int $days = 7): Collection
    {
        return AnimalHealth::query()->with('animal:id,tag_number,name')
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<=', now()->addDays($days)->endOfDay())
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('animal_health as later')
                    ->whereColumn('later.animal_id', 'animal_health.animal_id')
                    ->whereColumn('later.event_type', 'animal_health.event_type')
                    ->whereColumn('later.event_date', '>', 'animal_health.event_date');
            })
            ->orderBy('next_due_date')
            ->get();
    }

    /**
     * Creates one notification per open reminder for every member allowed to view animals.
     * Idempotent: a reminder is only ever announced once per user.
     */
    public function notify(int $days = 7): int
    {
        $created = 0;

        $accounts = DB::table('accounts')->where('status', 'active')->pluck('id');

        foreach ($accounts as $accountId) {
            $created += $this->context->runAs($accountId, function () use ($accountId, $days) {
                $reminders = $this->open($days);

                if ($reminders->isEmpty()) {
                    return 0;
                }

                $users = $this->recipients($accountId);
                $count = 0;

                foreach ($reminders as $reminder) {
                    $overdue = $reminder->next_due_date->isPast();
                    $tag = $reminder->animal?->tag_number ?? '—';
                    $marker = '[health:'.substr((string) $reminder->getKey(), 0, 8).']';
                    $message = __('farm.reminder_message', [
                        'type' => __('enums.HealthEventType.'.$reminder->event_type->value),
                        'animal' => $tag,
                        'date' => $reminder->next_due_date->format('Y-m-d'),
                    ])." {$marker}";

                    foreach ($users as $user) {
                        $exists = Notification::withoutGlobalScopes()->where('user_id', $user->getKey())->where('message', $message)->exists();

                        if (! $exists) {
                            (new Notification)->forceFill([
                                'user_id' => $user->getKey(),
                                'title' => __($overdue ? 'farm.reminder_overdue' : 'farm.reminder_upcoming'),
                                'message' => $message,
                                'type' => $overdue ? NotificationType::Warning : NotificationType::Info,
                                'status' => NotificationStatus::Unread,
                            ])->save();
                            $count++;
                        }
                    }
                }

                return $count;
            });
        }

        return $created;
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(string $accountId): Collection
    {
        $userIds = DB::table('account_memberships')->where('account_id', $accountId)->where('status', 'active')->pluck('user_id');

        return User::query()->whereIn('id', $userIds)->get()
            ->filter(fn (User $u) => $this->permissions->can($u, 'animals.view', $accountId))->values();
    }
}
