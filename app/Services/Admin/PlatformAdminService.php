<?php

namespace App\Services\Admin;

use App\Enums\AccountMembershipStatus;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\KycStatus;
use App\Enums\LocationType;
use App\Enums\MccOnboardingReviewStatus;
use App\Enums\UserAccountStatus;
use App\Enums\UserStatus;
use App\Models\Account;
use App\Models\AccountMembership;
use App\Models\Location;
use App\Models\MccOnboardingSubmission;
use App\Models\PlatformRole;
use App\Models\RegionalSupervisorDistrict;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

    /**
     * Records the outcome of an identity (KYC) review. Reads no ID number or photo: the reviewer's decision and reason only.
     * Never your own, and a reason is always required.
     *
     * @throws ValidationException
     */
    public function setKycStatus(User $actor, User $target, KycStatus $status, string $reason): void
    {
        $this->reason($reason);

        if ($target->getKey() === $actor->getKey()) {
            $this->fail('user', 'self_status');
        }

        $before = $target->kyc_status;
        $target->forceFill([
            'kyc_status' => $status,
            'kyc_verified_at' => $status === KycStatus::Verified ? now() : null,
            'kyc_verified_by' => $status === KycStatus::Verified ? $actor->getKey() : null,
            'kyc_rejection_reason' => $status === KycStatus::Rejected ? mb_substr(trim($reason), 0, 255) : null,
            'updated_by' => $actor->getKey(),
        ])->save();
        $this->audit->record('platform.user_kyc_changed', 'users', (string) $target->getKey(), $actor, ['from' => $before->value, 'to' => $status->value, 'reason' => mb_substr(trim($reason), 0, 255)]);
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

    public function reviewOnboarding(User $actor, MccOnboardingSubmission $submission, MccOnboardingReviewStatus $status, ?string $notes): ?string
    {
        if ($status === MccOnboardingReviewStatus::Pending) {
            $this->fail('review_status', 'review_status_invalid');
        }

        if ($status !== MccOnboardingReviewStatus::Approved && mb_strlen(trim((string) $notes)) < 3) {
            $this->fail('review_notes', 'reason_required');
        }

        $before = $submission->review_status;
        $temporaryPassword = null;

        DB::transaction(function () use ($actor, $submission, $status, $notes, &$temporaryPassword) {
            $submission->forceFill(['review_status' => $status, 'review_notes' => filled($notes) ? trim($notes) : null, 'reviewed_at' => now(), 'reviewed_by_user_id' => $actor->getKey()])->save();

            if ($status === MccOnboardingReviewStatus::Approved && $submission->linked_account_id === null) {
                $temporaryPassword = $this->provisionMcc($actor, $submission);
            }
        });

        $this->audit->record('platform.onboarding_reviewed', 'mcc_onboarding_submissions', (string) $submission->getKey(), $actor, ['from' => $before->value, 'to' => $status->value]);

        return $temporaryPassword;
    }

    /**
     * Records a completed onboarding wizard as a pending application. Nothing is created for the MCC until it is approved.
     *
     * @param  array<string, mixed>  $payload  see MccOnboardingWizard::payload()
     * @param  array{pass_count: int, decision: string}  $assessment
     */
    public function createOnboarding(User $actor, array $payload, array $assessment): MccOnboardingSubmission
    {
        $location = $payload['section1Location'] ?? [];
        $submission = new MccOnboardingSubmission;
        $submission->forceFill([
            'submission_code' => 'ADM'.now()->format('Y').random_int(100000, 999999),
            'business_name' => $payload['businessName'], 'common_name' => filled($payload['commonName'] ?? null) ? $payload['commonName'] : null,
            'manager_first_name' => $payload['managerFirstName'], 'manager_last_name' => $payload['managerLastName'],
            'manager_phone' => $payload['managerPhone'], 'manager_id_number' => $payload['managerIdNumber'],
            'location_province_id' => $location['provinceId'] ?? null, 'location_district_id' => $location['districtId'] ?? null, 'location_sector_id' => $location['sectorId'] ?? null,
            'location_cell_id' => $location['cellId'] ?? null, 'location_village_id' => $location['villageId'] ?? null,
            'final_decision' => $assessment['decision'], 'pass_count' => $assessment['pass_count'], 'section_payload' => $payload,
            'review_status' => MccOnboardingReviewStatus::Pending,
        ])->save();
        $this->audit->record('platform.onboarding_created', 'mcc_onboarding_submissions', (string) $submission->getKey(), $actor, ['code' => $submission->submission_code, 'decision' => $assessment['decision']]);

        return $submission;
    }

    /**
     * Saves an edited onboarding record. The stored columns that mirror the payload, and the linked account's name and district, follow it.
     * The audit entry names the fields that changed, never their values (they include personal data).
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $changed
     * @param  array{pass_count: int, decision: string}|null  $assessment
     */
    public function updateOnboarding(User $actor, MccOnboardingSubmission $submission, array $payload, array $changed, ?array $assessment): void
    {
        $location = $payload['section1Location'] ?? [];

        DB::transaction(function () use ($actor, $submission, $payload, $assessment, $location) {
            $submission->forceFill([
                'business_name' => $payload['businessName'] ?? $submission->business_name, 'common_name' => filled($payload['commonName'] ?? null) ? $payload['commonName'] : null,
                'manager_first_name' => $payload['managerFirstName'] ?? $submission->manager_first_name, 'manager_last_name' => $payload['managerLastName'] ?? $submission->manager_last_name,
                'manager_phone' => $payload['managerPhone'] ?? $submission->manager_phone, 'manager_id_number' => $payload['managerIdNumber'] ?? $submission->manager_id_number,
                'location_province_id' => ($location['provinceId'] ?? '') ?: null, 'location_district_id' => ($location['districtId'] ?? '') ?: null, 'location_sector_id' => ($location['sectorId'] ?? '') ?: null,
                'location_cell_id' => ($location['cellId'] ?? '') ?: null, 'location_village_id' => ($location['villageId'] ?? '') ?: null,
                'section_payload' => $payload,
            ] + ($assessment !== null ? ['final_decision' => $assessment['decision'], 'pass_count' => $assessment['pass_count']] : []))->save();

            if ($submission->linked_account_id !== null) {
                Account::query()->whereKey($submission->linked_account_id)->update(array_filter(['name' => $submission->business_name, 'operational_district_id' => $submission->location_district_id, 'updated_by' => $actor->getKey()], fn ($v) => $v !== null));
            }
        });

        $this->audit->record('platform.onboarding_edited', 'mcc_onboarding_submissions', (string) $submission->getKey(), $actor, ['fields' => $changed]);
    }

    /**
     * Approval creates the MCC account and gives its manager access. An existing user with the same phone is reused (their password is
     * untouched); otherwise the user is created with a one-time temporary password that is returned once and never stored in clear.
     */
    private function provisionMcc(User $actor, MccOnboardingSubmission $submission): ?string
    {
        $role = PlatformRole::query()->where('slug', 'manager')->first() ?? $this->fail('review_status', 'role_missing');
        $temporary = null;

        $account = (new Account)->forceFill([
            'code' => 'ACC_ONB_'.$submission->submission_code, 'name' => $submission->business_name, 'type' => AccountType::Tenant, 'status' => AccountStatus::Active,
            'operational_district_id' => $submission->location_district_id, 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
        ]);
        $account->save();

        $user = User::query()->where('phone', $submission->manager_phone)->first();
        if ($user === null) {
            $temporary = Str::password(12, symbols: false);
            $user = new User;
            $user->forceFill([
                'name' => trim($submission->manager_first_name.' '.$submission->manager_last_name), 'first_name' => $submission->manager_first_name, 'last_name' => $submission->manager_last_name,
                'phone' => $submission->manager_phone, 'id_number' => $submission->manager_id_number, 'status' => UserStatus::Active, 'account_type' => 'mcc',
                'password_hash' => Hash::make($temporary),
            ])->save();
        }

        (new UserAccount)->forceFill([
            'user_id' => $user->getKey(), 'account_id' => $account->getKey(), 'role' => $role->slug, 'platform_role_id' => $role->getKey(),
            'status' => UserAccountStatus::Active, 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
        ])->save();
        (new AccountMembership)->forceFill([
            'account_id' => $account->getKey(), 'user_id' => $user->getKey(), 'status' => AccountMembershipStatus::Active, 'member_since' => now(),
            'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
        ])->save();

        if ($user->default_account_id === null) {
            $user->forceFill(['default_account_id' => $account->getKey()])->save();
        }

        $submission->forceFill(['linked_user_id' => $user->getKey(), 'linked_account_id' => $account->getKey()])->save();
        $this->audit->record('platform.mcc_provisioned', 'accounts', (string) $account->getKey(), $actor, ['submission' => $submission->submission_code, 'manager_reused' => $temporary === null]);

        return $temporary;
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
