<?php

namespace App\Services\Community;

use App\Authorization\PermissionService;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates in-app notifications. Messages must never carry secrets or personal data of third parties.
 */
class Notifier
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function send(string $userId, string $title, string $message, NotificationType $type = NotificationType::Info): void
    {
        (new Notification)->forceFill([
            'user_id' => $userId, 'title' => mb_substr($title, 0, 200), 'message' => mb_substr($message, 0, 1000), 'type' => $type, 'status' => NotificationStatus::Unread,
        ])->save();
    }

    /**
     * Notifies every active member of the account whose role holds any of the codes.
     *
     * @param  list<string>  $anyOf
     * @return int number of users notified
     */
    public function toAccountMembers(string $accountId, array $anyOf, string $title, string $message, NotificationType $type = NotificationType::Info, ?string $exceptUserId = null): int
    {
        $count = 0;
        $users = User::query()->whereIn('id', DB::table('user_accounts')->where('account_id', $accountId)->where('status', 'active')->select('user_id'))->get();

        foreach ($users as $user) {
            if ($user->getKey() === $exceptUserId) {
                continue;
            }

            foreach ($anyOf as $code) {
                if ($this->permissions->can($user, $code, $accountId)) {
                    $this->send($user->getKey(), $title, $message, $type);
                    $count++;

                    break;
                }
            }
        }

        return $count;
    }
}
