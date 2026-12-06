<?php

namespace App\Models;

use App\Enums\KycStatus;
use App\Enums\RegistrationType;
use App\Enums\UserAccountType;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Table: public.users
 */
class User extends Authenticatable
{
    use HasUuids;

    protected $table = 'users';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'code',
        'name',
        'phone',
        'email',
        'nid',
        'address',
        'last_login',
        'last_login_ip',
        'last_login_device',
        'status',
        'default_account_id',
        'province',
        'district',
        'sector',
        'cell',
        'village',
        'id_number',
        'id_front_photo_url',
        'id_back_photo_url',
        'selfie_photo_url',
        'kyc_status',
        'kyc_verified_at',
        'kyc_verified_by',
        'kyc_rejection_reason',
        'account_type',
        'referred_by',
        'onboarded_by',
        'referral_code',
        'referral_count',
        'onboarded_count',
        'total_points',
        'available_points',
        'registration_type',
        'created_by',
        'updated_by',
        'immis_member_id',
        'immis_linked_at',
        'first_name',
        'last_name',
        'supplier_segment',
    ];

    protected $hidden = [
        'password_hash',
        'token',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'last_login' => 'datetime',
            'status' => UserStatus::class,
            'kyc_status' => KycStatus::class,
            'kyc_verified_at' => 'datetime',
            'account_type' => UserAccountType::class,
            'referred_by' => 'integer',
            'onboarded_by' => 'integer',
            'referral_count' => 'integer',
            'onboarded_count' => 'integer',
            'total_points' => 'integer',
            'available_points' => 'integer',
            'registration_type' => RegistrationType::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'immis_member_id' => 'integer',
            'immis_linked_at' => 'datetime',
        ];
    }

    /**
     * Gemura stores the credential in users.password_hash, not "password".
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    /**
     * users has no remember_token column (users.token is a legacy
     * credential and must never be reused), so "remember me" is disabled.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_account_id', 'id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function accountMembershipsByCreatedBy(): HasMany
    {
        return $this->hasMany(AccountMembership::class, 'created_by', 'id');
    }

    public function accountMembershipsByUpdatedBy(): HasMany
    {
        return $this->hasMany(AccountMembership::class, 'updated_by', 'id');
    }

    public function accountMembershipsByUser(): HasMany
    {
        return $this->hasMany(AccountMembership::class, 'user_id', 'id');
    }

    public function accountsByCreatedBy(): HasMany
    {
        return $this->hasMany(Account::class, 'created_by', 'id');
    }

    public function accountsByRegionalSupervisorUser(): HasMany
    {
        return $this->hasMany(Account::class, 'regional_supervisor_user_id', 'id');
    }

    public function accountsByUpdatedBy(): HasMany
    {
        return $this->hasMany(Account::class, 'updated_by', 'id');
    }

    public function animalHealth(): HasMany
    {
        return $this->hasMany(AnimalHealth::class, 'vet_user_id', 'id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'created_by_user_id', 'id');
    }

    public function feedComments(): HasMany
    {
        return $this->hasMany(FeedComment::class, 'user_id', 'id');
    }

    public function feedInteractions(): HasMany
    {
        return $this->hasMany(FeedInteraction::class, 'user_id', 'id');
    }

    public function feedPosts(): HasMany
    {
        return $this->hasMany(FeedPost::class, 'user_id', 'id');
    }

    public function feedStories(): HasMany
    {
        return $this->hasMany(FeedStory::class, 'user_id', 'id');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'created_by', 'id');
    }

    public function inventorySales(): HasMany
    {
        return $this->hasMany(InventorySale::class, 'created_by', 'id');
    }

    public function mccGateDeliveries(): HasMany
    {
        return $this->hasMany(MccGateDelivery::class, 'recorded_by_user_id', 'id');
    }

    public function mccMilkTestResults(): HasMany
    {
        return $this->hasMany(MccMilkTestResult::class, 'tested_by_user_id', 'id');
    }

    public function mccOnboardingSubmissionsByLinkedUser(): HasMany
    {
        return $this->hasMany(MccOnboardingSubmission::class, 'linked_user_id', 'id');
    }

    public function mccOnboardingSubmissionsByReviewedByUser(): HasMany
    {
        return $this->hasMany(MccOnboardingSubmission::class, 'reviewed_by_user_id', 'id');
    }

    public function mccStaffShifts(): HasMany
    {
        return $this->hasMany(MccStaffShift::class, 'user_id', 'id');
    }

    public function milkSales(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'recorded_by', 'id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }

    public function passwordResets(): HasMany
    {
        return $this->hasMany(PasswordReset::class, 'user_id', 'id');
    }

    public function regionalSupervisorDistricts(): HasMany
    {
        return $this->hasMany(RegionalSupervisorDistrict::class, 'user_id', 'id');
    }

    public function supplierMilkOnboardings(): HasMany
    {
        return $this->hasMany(SupplierMilkOnboarding::class, 'user_id', 'id');
    }

    public function supplierTransfers(): HasMany
    {
        return $this->hasMany(SupplierTransfer::class, 'supplier_user_id', 'id');
    }

    public function userAccounts(): HasMany
    {
        return $this->hasMany(UserAccount::class, 'user_id', 'id');
    }

    public function userBookmarks(): HasMany
    {
        return $this->hasMany(UserBookmark::class, 'user_id', 'id');
    }

    public function userOnboardings(): HasMany
    {
        return $this->hasMany(UserOnboarding::class, 'user_id', 'id');
    }

    public function userPoints(): HasMany
    {
        return $this->hasMany(UserPoint::class, 'user_id', 'id');
    }

    public function userReferralsByReferred(): HasMany
    {
        return $this->hasMany(UserReferral::class, 'referred_id', 'id');
    }

    public function userReferralsByReferrer(): HasMany
    {
        return $this->hasMany(UserReferral::class, 'referrer_id', 'id');
    }

    public function userRelationshipsByFollower(): HasMany
    {
        return $this->hasMany(UserRelationship::class, 'follower_id', 'id');
    }

    public function userRelationshipsByFollowing(): HasMany
    {
        return $this->hasMany(UserRelationship::class, 'following_id', 'id');
    }

    public function userRewards(): HasMany
    {
        return $this->hasMany(UserReward::class, 'user_id', 'id');
    }

    public function usersByCreatedBy(): HasMany
    {
        return $this->hasMany(User::class, 'created_by', 'id');
    }

    public function usersByUpdatedBy(): HasMany
    {
        return $this->hasMany(User::class, 'updated_by', 'id');
    }
}
