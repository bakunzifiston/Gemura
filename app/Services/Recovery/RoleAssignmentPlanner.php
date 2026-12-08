<?php

namespace App\Services\Recovery;

use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Replaces the blanket `system_admin` role that the old system gave to (almost) every account owner with the least-privilege
 * role the person actually needs in THAT account, judged from what they did there and from who else works in the account.
 *
 * Rules, first match wins (only assignments inside tenant accounts; roles in `admin`-type accounts are platform roles and are
 * never touched):
 *  1. recorded ledger entries, payroll runs or loans for the account ........................ admin (finance, team and operations)
 *  2. the account has other active members (the owner runs a team) ........................... admin (can assign roles)
 *  3. recorded sales, milk production, products, animals or farms for the account ............ manager (operations, no finance)
 *  4. no activity: by kind of user - customer -> customer, supplier/farmer -> supplier, vet -> veterinary_officer,
 *     collector -> collector, agent -> agent, MCC -> manager, anything else -> viewer.
 * `system_admin` is never granted by this planner. Every change is recorded (old role, new role, reason, evidence) in a JSON
 * file and in the audit trail, and can be rolled back from that file.
 */
class RoleAssignmentPlanner
{
    private const BY_KIND = ['customer' => 'customer', 'supplier' => 'supplier', 'farmer' => 'supplier', 'veterinarian' => 'veterinary_officer', 'collector' => 'collector', 'agent' => 'agent', 'mcc' => 'manager'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{changes: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function plan(string $fromRole = 'system_admin'): array
    {
        $roles = DB::table('platform_roles')->whereIn('slug', ['admin', 'manager', 'supplier', 'customer', 'veterinary_officer', 'collector', 'agent', 'viewer'])->pluck('id', 'slug')->all();
        $rows = DB::table('user_accounts as ua')
            ->join('accounts as a', 'a.id', '=', 'ua.account_id')
            ->join('users as u', 'u.id', '=', 'ua.user_id')
            ->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('r.slug', $fromRole)->where('a.type', 'tenant')
            ->orderBy('ua.created_at')->orderBy('ua.id')
            ->get(['ua.id as user_account_id', 'ua.user_id', 'ua.account_id', 'ua.status', 'ua.role as old_role', 'ua.platform_role_id as old_role_id', 'u.account_type as kind', 'a.name as account_name']);

        $evidence = $this->evidence($rows->pluck('user_account_id')->all());
        $changes = [];

        foreach ($rows as $row) {
            $e = $evidence[$row->user_account_id];
            [$slug, $reason] = $this->decide($row->kind, $e);

            if (! isset($roles[$slug])) {
                throw new RuntimeException("Role '{$slug}' does not exist in this database.");
            }

            $changes[] = ['user_account_id' => $row->user_account_id, 'user_id' => $row->user_id, 'account_id' => $row->account_id, 'status' => $row->status, 'old_role' => $row->old_role, 'old_role_id' => $row->old_role_id,
                'new_role' => $slug, 'new_role_id' => $roles[$slug], 'reason' => $reason, 'evidence' => $e];
        }

        $summary = ['assignments' => count($changes)];

        foreach ($changes as $c) {
            $summary['to:'.$c['new_role']] = ($summary['to:'.$c['new_role']] ?? 0) + 1;
            $summary['reason:'.$c['reason']] = ($summary['reason:'.$c['reason']] ?? 0) + 1;
        }

        return ['changes' => $changes, 'summary' => $summary];
    }

    /**
     * @param  array<string, int>  $e
     * @return array{0: string, 1: string}
     */
    private function decide(?string $kind, array $e): array
    {
        return match (true) {
            $e['finance'] > 0 => ['admin', 'finance_activity'],
            $e['team'] > 0 => ['admin', 'owns_a_team'],
            $e['operations'] > 0 => ['manager', 'operations_activity'],
            default => [self::BY_KIND[(string) $kind] ?? 'viewer', 'no_activity_role_by_kind'],
        };
    }

    /**
     * What each person did in each account.
     *
     * @param  list<string>  $ids  user_accounts ids
     * @return array<string, array{finance: int, operations: int, team: int}>
     */
    private function evidence(array $ids): array
    {
        $out = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $rows = DB::select("
                select ua.id,
                  (select count(*) from accounting_transactions t where t.created_by = ua.user_id and t.account_id = ua.account_id)
                  + (select count(*) from payroll_runs pr where pr.created_by = ua.user_id and pr.account_id = ua.account_id)
                  + (select count(*) from loans l where l.created_by = ua.user_id and l.lender_account_id = ua.account_id) as finance,
                  (select count(*) from milk_sales s where s.recorded_by = ua.user_id and ua.account_id in (s.supplier_account_id, s.customer_account_id))
                  + (select count(*) from milk_productions mp where mp.created_by = ua.user_id and mp.account_id = ua.account_id)
                  + (select count(*) from products p where p.created_by = ua.user_id and p.account_id = ua.account_id)
                  + (select count(*) from animals an where an.created_by = ua.user_id and an.account_id = ua.account_id)
                  + (select count(*) from farms f where f.created_by = ua.user_id and f.account_id = ua.account_id) as operations,
                  (select count(*) from user_accounts o where o.account_id = ua.account_id and o.user_id <> ua.user_id and o.status = 'active') as team
                from user_accounts ua where ua.id in ({$in})", $chunk);

            foreach ($rows as $r) {
                $out[$r->id] = ['finance' => (int) $r->finance, 'operations' => (int) $r->operations, 'team' => (int) $r->team];
            }
        }

        return $out;
    }

    /**
     * Writes the plan. Returns the number of assignments changed and the path of the rollback file.
     *
     * @param  array{changes: list<array<string, mixed>>, summary: array<string, int>}  $plan
     * @return array{changed: int, file: string}
     */
    public function apply(array $plan): array
    {
        $file = storage_path('app/private/recovery/role_assignment_'.now()->format('Ymd_His').'.json');
        File::ensureDirectoryExists(dirname($file));

        DB::transaction(function () use ($plan, $file) {
            File::put($file, json_encode($plan, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            foreach ($plan['changes'] as $c) {
                DB::table('user_accounts')->where('id', $c['user_account_id'])->where('platform_role_id', $c['old_role_id'])->update(['platform_role_id' => $c['new_role_id'], 'role' => $c['new_role']]);
            }

            $this->audit->record('recovery.roles_reassigned', 'user_accounts', '*', null, $plan['summary'] + ['file' => basename($file)]);
        });

        return ['changed' => count($plan['changes']), 'file' => $file];
    }

    /** Restores the roles recorded in a plan file written by apply(). */
    public function rollback(string $file): int
    {
        $plan = json_decode((string) File::get($file), true, 512, JSON_THROW_ON_ERROR);
        $restored = 0;

        DB::transaction(function () use ($plan, &$restored) {
            foreach ($plan['changes'] as $c) {
                $restored += DB::table('user_accounts')->where('id', $c['user_account_id'])->where('platform_role_id', $c['new_role_id'])->update(['platform_role_id' => $c['old_role_id'], 'role' => $c['old_role']]);
            }

            $this->audit->record('recovery.roles_rollback', 'user_accounts', '*', null, ['restored' => $restored]);
        });

        return $restored;
    }
}
