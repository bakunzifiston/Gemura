<?php

namespace App\Services\Community;

use App\Models\User;
use App\Models\UserPoint;
use App\Models\UserReferral;
use App\Models\UserReward;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Points, rewards and referrals are recorded by platform staff only; no automatic earning rules exist
 * (none are defined by the schema or the brief). Users can only read their own.
 */
class RewardsService
{
    public function __construct(private readonly AuditLogger $audit, private readonly Notifier $notifier) {}

    public function balance(string $userId): int
    {
        return (int) UserPoint::withoutGlobalScopes()->where('user_id', $userId)->sum('points');
    }

    /** A signed points entry; the balance may never go below zero. */
    public function award(User $target, int $points, string $reason, User $staff): UserPoint
    {
        if ($points === 0 || abs($points) > 100000) {
            $this->fail('points', 'points_invalid');
        }

        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }

        return DB::transaction(function () use ($target, $points, $reason, $staff) {
            DB::table('users')->where('id', $target->getKey())->lockForUpdate()->first();

            if ($this->balance($target->getKey()) + $points < 0) {
                $this->fail('points', 'points_balance_negative');
            }

            $entry = (new UserPoint)->forceFill(['user_id' => $target->getKey(), 'points' => $points, 'reason' => trim($reason)]);
            $entry->save();
            $this->audit->record('rewards.points_recorded', 'user_points', (string) $entry->getKey(), $staff, ['user_id' => $target->getKey(), 'points' => $points]);
            $this->notifier->send($target->getKey(), __('community.notify.points_title'), __('community.notify.points_body', ['points' => $points]));

            return $entry;
        });
    }

    public function grantReward(User $target, string $type, ?string $amount, ?int $points, ?string $description, User $staff): UserReward
    {
        $worth = ($amount !== null && bccomp($amount, '0', 2) > 0) || ($points !== null && $points > 0);

        if (blank($type) || ! $worth) {
            $this->fail('reward_type', 'reward_invalid');
        }

        $reward = (new UserReward)->forceFill(['user_id' => $target->getKey(), 'reward_type' => trim($type), 'amount' => $amount === null ? null : bcadd($amount, '0', 2), 'points' => $points, 'description' => $description]);
        $reward->save();
        $this->audit->record('rewards.reward_granted', 'user_rewards', (string) $reward->getKey(), $staff, ['user_id' => $target->getKey(), 'type' => $type]);

        return $reward;
    }

    /** A user can be referred once, never by themselves (assumption, see docs). */
    public function recordReferral(User $referrer, User $referred, User $staff): UserReferral
    {
        if ($referrer->getKey() === $referred->getKey()) {
            $this->fail('referred_id', 'referral_self');
        }

        return DB::transaction(function () use ($referrer, $referred, $staff) {
            DB::table('users')->where('id', $referred->getKey())->lockForUpdate()->first();

            if (UserReferral::withoutGlobalScopes()->where('referred_id', $referred->getKey())->exists()) {
                $this->fail('referred_id', 'referral_exists');
            }

            if ($this->leadsBackTo($referrer->getKey(), $referred->getKey())) {
                $this->fail('referred_id', 'referral_loop');
            }

            $referral = (new UserReferral)->forceFill(['referrer_id' => $referrer->getKey(), 'referred_id' => $referred->getKey()]);
            $referral->save();
            $this->audit->record('rewards.referral_recorded', 'user_referrals', (string) $referral->getKey(), $staff);

            return $referral;
        });
    }

    /** Whether the referrer was (directly or through a chain) referred by this person: that would make a loop. */
    private function leadsBackTo(string $referrerId, string $personId): bool
    {
        $seen = [];
        $current = $referrerId;

        while ($current !== null && ! in_array($current, $seen, true) && count($seen) < 50) {
            if ($current === $personId) {
                return true;
            }

            $seen[] = $current;
            $current = UserReferral::withoutGlobalScopes()->where('referred_id', $current)->value('referrer_id');
        }

        return false;
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
