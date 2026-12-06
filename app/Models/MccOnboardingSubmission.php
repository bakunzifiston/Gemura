<?php

namespace App\Models;

use App\Enums\MccOnboardingReviewStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_onboarding_submissions
 */
class MccOnboardingSubmission extends Model
{
    use HasUuids;

    protected $table = 'mcc_onboarding_submissions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'submission_code',
        'business_name',
        'common_name',
        'manager_first_name',
        'manager_last_name',
        'manager_phone',
        'manager_id_number',
        'location_province_id',
        'location_district_id',
        'location_sector_id',
        'location_cell_id',
        'location_village_id',
        'final_decision',
        'pass_count',
        'section_payload',
        'google_sheet_status',
        'google_sheet_response',
        'google_sheet_error',
        'review_status',
        'review_notes',
        'reviewed_at',
        'reviewed_by_user_id',
        'linked_user_id',
        'linked_account_id',
    ];

    protected function casts(): array
    {
        return [
            'pass_count' => 'integer',
            'section_payload' => 'array',
            'google_sheet_response' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'review_status' => MccOnboardingReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function linkedAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'linked_account_id', 'id');
    }

    public function linkedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_user_id', 'id');
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id', 'id');
    }
}
