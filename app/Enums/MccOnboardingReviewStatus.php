<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MccOnboardingReviewStatus".
 */
enum MccOnboardingReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case NeedsChanges = 'needs_changes';
}
