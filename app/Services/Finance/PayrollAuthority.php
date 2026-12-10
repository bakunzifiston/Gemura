<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Who may authorize payroll in an account and whether "the person who generated a run cannot record its payments" applies there.
 * Everything is evaluated per account, so one person can be accountant of several MCCs with independent permissions in each.
 */
class PayrollAuthority
{
    /** One of 'off', 'auto', 'always' (the earlier true/false flag reads as always/off). */
    public function mode(): string
    {
        $value = config('finance.payroll_separation_of_duties');

        return match (true) {
            $value === true, $value === 'true', $value === '1', $value === 1, $value === 'always' => 'always',
            $value === 'auto' => 'auto',
            default => 'off',
        };
    }

    /** Active members of the account whose role holds payroll.approve (the people who can authorize payments). */
    public function approverCount(string $accountId): int
    {
        return DB::table('user_accounts as ua')
            ->join('users as u', 'u.id', '=', 'ua.user_id')
            ->join('platform_role_permissions as rp', 'rp.platform_role_id', '=', 'ua.platform_role_id')
            ->join('platform_permissions as pp', 'pp.id', '=', 'rp.platform_permission_id')
            ->where('ua.account_id', $accountId)->where('ua.status', 'active')->where('u.status', 'active')->where('pp.code', 'payroll.approve')
            ->distinct()->count('ua.user_id');
    }

    public function separationApplies(string $accountId): bool
    {
        return match ($this->mode()) {
            'always' => true,
            'auto' => $this->approverCount($accountId) >= (int) config('finance.payroll_separation_min_approvers', 2),
            default => false,
        };
    }
}
