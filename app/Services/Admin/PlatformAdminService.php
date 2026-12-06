<?php

namespace App\Services\Admin;

use App\Enums\AccountStatus;
use App\Enums\LocationType;
use App\Enums\MccOnboardingReviewStatus;
use App\Enums\UserStatus;
use App\Models\Account;
use App\Models\Location;
use App\Models\MccOnboardingSubmission;
use App\Models\RegionalSupervisorDistrict;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Platform-level administration. Every method is audited and needs a written reason where it changes access.
 */
class PlatformAdminService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function setUserStatus(User $actor, User $target, UserStatus $status, string $reason): void
    {
        $this->reason($reason);

        if ($target->getKey() === $actor->getKey()) {
            $this->fail('user', 'self_status');
        }

        $before = $target->status;
        $target->forceFill(['status' => $status, 'updated_by' => $actor->getKey()])->save();
        $this->audit->record('platform.user_status_changed', 'users', (string) $target->getKey(), $actor, ['from' => $before->value, 'to' => $status->value, 'reason' => trim($reason)]);
    }

    public function setAccountStatus(User $actor, Account $account, AccountStatus $status, string $reason): void
    {
        $this->reason($reason);

        if ($account->type->value === 'admin' && $status === AccountStatus::Inactive) {
            $this->fail('account', 'admin_account_locked');
        }

        $before = $account->status;
        $account->forceFill(['status' => $status, 'updated_by' => $actor->getKey()])->save();
        $this->audit->record('platform.account_status_changed', 'accounts', (string) $account->getKey(), $actor, ['from' => $before->value, 'to' => $status->value, 'reason' => trim($reason)]);
    }

    /**
     * Records that a user supervises a district. This grants NO data access: the access rule is an open decision (U12).
     */
    public function assignSupervisor(User $actor, User $supervisor, string $districtId): RegionalSupervisorDistrict
    {
        $district = Location::query()->find($districtId);

        if ($district === null || $district->location_type !== LocationType::District) {
            $this->fail('district_location_id', 'district_invalid');
        }

        if (! $supervisor->isActive()) {
            $this->fail('email', 'user_inactive');
        }

        return DB::transaction(function () use ($actor, $supervisor, $district) {
            if (RegionalSupervisorDistrict::query()->where('user_id', $supervisor->getKey())->where('district_location_id', $district->getKey())->exists()) {
                $this->fail('district_location_id', 'duplicate_record');
            }

            $link = (new RegionalSupervisorDistrict)->forceFill(['user_id' => $supervisor->getKey(), 'district_location_id' => $district->getKey()]);
            $link->save();
            $this->audit->record('platform.supervisor_assigned', 'regional_supervisor_districts', (string) $link->getKey(), $actor, ['user_id' => $supervisor->getKey(), 'district' => $district->code]);

            return $link;
        });
    }

    public function removeSupervisor(User $actor, RegionalSupervisorDistrict $link): void
    {
        $link->delete();
        $this->audit->record('platform.supervisor_removed', 'regional_supervisor_districts', (string) $link->getKey(), $actor, ['user_id' => $link->user_id]);
    }

    public function reviewOnboarding(User $actor, MccOnboardingSubmission $submission, MccOnboardingReviewStatus $status, ?string $notes): void
    {
        if ($status === MccOnboardingReviewStatus::Pending) {
            $this->fail('review_status', 'review_status_invalid');
        }

        if ($status !== MccOnboardingReviewStatus::Approved && mb_strlen(trim((string) $notes)) < 3) {
            $this->fail('review_notes', 'reason_required');
        }

        $before = $submission->review_status;
        $submission->forceFill(['review_status' => $status, 'review_notes' => filled($notes) ? trim($notes) : null, 'reviewed_at' => now(), 'reviewed_by_user_id' => $actor->getKey()])->save();
        $this->audit->record('platform.onboarding_reviewed', 'mcc_onboarding_submissions', (string) $submission->getKey(), $actor, ['from' => $before->value, 'to' => $status->value]);
    }

    private function reason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
