<?php

namespace App\Services\Admin;

use App\Models\Account;
use App\Services\Recovery\RecoveryReadiness;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only picture of account and data completeness for platform staff. Nothing is assigned, merged or changed: it only shows where an
 * owner, a role or an account link is missing so that people can ask for it (role requests) and a platform administrator can answer.
 */
class DataHealthService
{
    private const MANAGER_ROLES = ['admin', 'manager', 'system_admin'];

    public function __construct(private readonly RecoveryReadiness $readiness, private readonly RoleRequestService $requests) {}

    /**
     * @return array{
     *     accountsWithoutManager: array{total: int, individual: int, mcc: Collection<int, object>, multiMember: Collection<int, object>},
     *     dataWithoutMembers: Collection<int, object>,
     *     usersWithoutAccount: array{total: int, active: int, signedIn: int},
     *     membershipsWithoutRole: int,
     *     payrollBlocked: Collection<int, object>,
     *     payrollSingleApprover: Collection<int, object>,
     *     sharedPhones: int
     * }
     */
    public function summary(): array
    {
        $withoutManager = collect($this->readiness->accountsWithoutManager())->pluck('account_id');
        $mccIds = Account::query()->collectionCentres()->where('accounts.status', 'active')->pluck('accounts.id');
        $mccWithout = $withoutManager->intersect($mccIds)->values();
        $openManagerRequests = collect($this->requests->open())->where('role', 'manager')->groupBy('account_id')->map->count();

        $detail = fn ($ids) => $ids->isEmpty() ? collect() : DB::table('accounts as a')->whereIn('a.id', $ids)->orderBy('a.name')
            ->selectRaw("a.id, a.name, a.code, (select count(*) from user_accounts ua where ua.account_id = a.id and ua.status = 'active') as members,
                (select string_agg(distinct r.name, ', ') from user_accounts ua join platform_roles r on r.id = ua.platform_role_id where ua.account_id = a.id and ua.status = 'active') as roles,
                exists(select 1 from mcc_onboarding_submissions s where s.linked_account_id = a.id and s.review_status = 'approved') as onboarded")->get();

        $mcc = $detail($mccWithout)->each(fn ($a) => $a->open_requests = (int) ($openManagerRequests[$a->id] ?? 0));
        $others = $detail($withoutManager->diff($mccWithout)->values());
        // Legitimate: one person running their own account (a farmer, a customer). Not legitimate: several people and nobody in charge.
        $multiMember = $others->where('members', '>', 1)->values();

        $noAccount = DB::table('users as u')->whereNotExists(fn ($q) => $q->from('user_accounts as ua')->whereColumn('ua.user_id', 'u.id'));

        return [
            'accountsWithoutManager' => ['total' => $withoutManager->count(), 'individual' => $others->count() - $multiMember->count(), 'mcc' => $mcc, 'multiMember' => $multiMember],
            'dataWithoutMembers' => $this->dataWithoutMembers(),
            'usersWithoutAccount' => [
                'total' => (clone $noAccount)->count(), 'active' => (clone $noAccount)->where('u.status', 'active')->count(),
                'signedIn' => (clone $noAccount)->whereNotNull('u.last_login')->count(),
            ],
            'membershipsWithoutRole' => count($this->readiness->rolelessMemberships()),
            'payrollBlocked' => $this->payrollBlocked(),
            'payrollSingleApprover' => $this->payrollSingleApprover(),
            'sharedPhones' => count($this->readiness->phoneCollisions()),
        ];
    }

    /** Accounts that hold business records (sales, ledger, farms) but have no active member: nobody can sign in to see their own data. */
    private function dataWithoutMembers(): Collection
    {
        return DB::table('accounts as a')->where('a.type', 'tenant')
            ->whereNotExists(fn ($q) => $q->from('user_accounts as ua')->whereColumn('ua.account_id', 'a.id')->where('ua.status', 'active'))
            ->where(fn ($q) => $q->whereExists(fn ($s) => $s->from('milk_sales as s')->whereRaw('s.supplier_account_id = a.id or s.customer_account_id = a.id'))
                ->orWhereExists(fn ($s) => $s->from('accounting_transactions as t')->whereColumn('t.account_id', 'a.id'))
                ->orWhereExists(fn ($s) => $s->from('farms as f')->whereColumn('f.account_id', 'a.id')))
            ->orderBy('a.name')->get(['a.id', 'a.name', 'a.code']);
    }

    /** Accounts that generated payroll and have exactly one person who can authorize payments: "the generator cannot pay" is not enforced there. */
    private function payrollSingleApprover(): Collection
    {
        return DB::table('payroll_runs as p')->join('accounts as a', 'a.id', '=', 'p.account_id')
            ->whereRaw("(select count(distinct ua.user_id) from user_accounts ua join users u on u.id = ua.user_id join platform_role_permissions rp on rp.platform_role_id = ua.platform_role_id join platform_permissions pp on pp.id = rp.platform_permission_id where ua.account_id = p.account_id and ua.status = 'active' and u.status = 'active' and pp.code = 'payroll.approve') = 1")
            ->groupBy('a.id', 'a.name', 'a.code')->orderBy('a.name')->selectRaw('a.id, a.name, a.code, count(*) as runs')->get();
    }

    /** Accounts that generated payroll but have nobody who can pay a payslip (`payroll.approve`). Payments stay disabled until decision D2. */
    private function payrollBlocked(): Collection
    {
        return DB::table('payroll_runs as p')->join('accounts as a', 'a.id', '=', 'p.account_id')
            ->whereNotExists(fn ($q) => $q->from('user_accounts as ua')->join('platform_role_permissions as rp', 'rp.platform_role_id', '=', 'ua.platform_role_id')
                ->join('platform_permissions as pp', 'pp.id', '=', 'rp.platform_permission_id')->whereColumn('ua.account_id', 'p.account_id')->where('ua.status', 'active')->where('pp.code', 'payroll.approve'))
            ->groupBy('a.id', 'a.name', 'a.code')->orderBy('a.name')->selectRaw('a.id, a.name, a.code, count(*) as runs')->get();
    }
}
