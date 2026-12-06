<?php

namespace App\Authorization;

use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Creates missing account_memberships rows for VALID active user_accounts assignments.
 *
 * Eligible only if: the user_accounts row, the user, the account and the role are all
 * active, platform_role_id is set, and the text `role` equals the role's slug.
 * Existing memberships (any status) are never modified. Everything else is skipped and
 * reported with a reason; mismatching or otherwise unclear rows are flagged "ambiguous".
 * Idempotent: running it again creates nothing.
 */
class MembershipBackfillService
{
    public const CREATE = 'create';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{create: list<array<string, string|null>>, skipped: list<array<string, string|null>>, summary: array<string, int>}
     */
    public function plan(): array
    {
        $rows = DB::table('user_accounts as ua')
            ->join('users as u', 'u.id', '=', 'ua.user_id')
            ->join('accounts as a', 'a.id', '=', 'ua.account_id')
            ->leftJoin('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->leftJoin('account_memberships as am', function ($join) {
                $join->on('am.user_id', '=', 'ua.user_id')->on('am.account_id', '=', 'ua.account_id');
            })
            ->orderBy('ua.created_at')->orderBy('ua.id')
            ->get([
                'ua.id as user_account_id', 'ua.user_id', 'ua.account_id', 'ua.status as ua_status', 'ua.role as role_text',
                'ua.platform_role_id', 'ua.created_at as ua_created_at', 'u.status as user_status', 'a.status as account_status',
                'r.slug as role_slug', 'r.is_active as role_active', 'am.status as membership_status',
            ]);

        $create = [];
        $skipped = [];

        foreach ($rows as $row) {
            [$reason, $ambiguous] = $this->classify($row);
            $entry = [
                'user_account_id' => $row->user_account_id, 'user_id' => $row->user_id, 'account_id' => $row->account_id,
                'ua_created_at' => $row->ua_created_at,
            ];

            if ($reason === self::CREATE) {
                $create[] = $entry;
            } else {
                $skipped[] = $entry + ['reason' => $reason, 'ambiguous' => $ambiguous ? 'yes' : 'no'];
            }
        }

        $summary = ['assignments' => $rows->count(), 'to_create' => count($create), 'skipped' => count($skipped)];
        foreach ($skipped as $s) {
            $summary['skipped:'.$s['reason']] = ($summary['skipped:'.$s['reason']] ?? 0) + 1;
        }
        $summary['ambiguous'] = count(array_filter($skipped, fn ($s) => $s['ambiguous'] === 'yes'));

        return compact('create', 'skipped', 'summary');
    }

    /**
     * Writes the planned memberships. Returns the number actually inserted.
     *
     * @param  array{create: list<array<string, string|null>>, skipped: list<array<string, string|null>>, summary: array<string, int>}  $plan
     */
    public function apply(array $plan): int
    {
        $inserted = 0;

        DB::transaction(function () use ($plan, &$inserted) {
            foreach (array_chunk($plan['create'], 500) as $chunk) {
                // insertOrIgnore + the (account_id, user_id) unique index make this safe to repeat or race.
                $inserted += DB::table('account_memberships')->insertOrIgnore(array_map(fn ($e) => [
                    'id' => (string) Str::uuid(),
                    'account_id' => $e['account_id'],
                    'user_id' => $e['user_id'],
                    'status' => 'active',
                    'member_since' => $e['ua_created_at'],
                    'updated_at' => now(),
                ], $chunk));
            }

            $this->audit->record('memberships_backfilled', 'account_membership', '*', null, $plan['summary'] + ['inserted' => $inserted]);
        });

        foreach ($plan['skipped'] as $skip) {
            Log::log($skip['ambiguous'] === 'yes' ? 'warning' : 'info', 'membership backfill skipped assignment', $skip);
        }

        return $inserted;
    }

    /**
     * @return array{0: string, 1: bool} reason and whether the row is ambiguous
     */
    private function classify(object $row): array
    {
        return match (true) {
            $row->membership_status !== null && $row->membership_status !== 'active' => ['membership_exists_not_active', true],
            $row->membership_status !== null => ['membership_exists', false],
            $row->ua_status !== 'active' => ['assignment_not_active', false],
            $row->user_status !== 'active' => ['user_not_active', false],
            $row->account_status !== 'active' => ['account_not_active', false],
            $row->platform_role_id === null => ['no_platform_role', true],
            $row->role_active === null || ! $row->role_active => ['role_not_active', false],
            $row->role_text !== $row->role_slug => ['role_text_mismatch', true],
            default => [self::CREATE, false],
        };
    }
}
