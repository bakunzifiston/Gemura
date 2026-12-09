<?php

namespace App\Http\Controllers\Platform;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\MccOnboardingSubmission;
use App\Services\Admin\MccOnboardingWizard;
use App\Services\Admin\PlatformAdminService;
use App\Services\Audit\AuditLogger;
use App\Services\Recovery\TestRecords;
use App\Services\Reports\MccAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Platform view of accounts: directory data only, never business records.
 */
class AccountDirectoryController extends Controller
{
    public function index(Request $request, AuditLogger $audit, TestRecords $tests)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', 'in:tenant,branch,admin'], 'status' => ['nullable', Rule::enum(AccountStatus::class)], 'directory' => ['nullable', 'in:mcc,mcc_inactive'], 'per_page' => ['nullable', 'in:10,25,50,100'], 'export' => ['nullable', 'in:csv']]);

        $accounts = Account::query()->select(['id', 'code', 'name', 'type', 'status'])
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'ilike', '%'.addcslashes($t, '%_\\').'%')->orWhere('code', 'ilike', '%'.addcslashes($t, '%_\\').'%')))
            ->when($f['directory'] ?? null, fn ($q, $d) => $d === 'mcc' ? $q->collectionCentres()->where('status', AccountStatus::Active) : $q->inactiveCollectionCentres())
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')->orderBy('id');

        if (($f['export'] ?? null) === 'csv' && isset($f['directory'])) {
            return $this->exportDirectory($request, $accounts, $audit);
        }

        $accounts = $accounts->paginate((int) ($f['per_page'] ?? 50))->withQueryString();
        $stats = isset($f['directory']) ? $this->directoryStats($accounts->pluck('id')->all()) : [];

        $audit->record('platform_accounts_listed', 'account', '*', $request->user(), ['page' => $accounts->currentPage()]);

        return $request->expectsJson() ? response()->json($accounts) : view(isset($f['directory']) ? 'admin.mcc-directory' : 'admin.accounts', ['accounts' => $accounts, 'filters' => $f, 'stats' => $stats, 'testIds' => array_flip($tests->accountIds()), 'editable' => $request->user()->can('platform.onboarding.review') ? MccOnboardingSubmission::query()->whereIn('linked_account_id', $accounts->pluck('id'))->pluck('id', 'linked_account_id') : collect()]);
    }

    /**
     * Per-MCC counts and volumes for one page of the directory. Only accepted sales count toward litres.
     *
     * @param  list<string>  $ids
     * @return array<string, array{members: int, suppliers: int, customers: int, sales: float, collections: float, district: ?string}>
     */
    private function directoryStats(array $ids): array
    {
        $count = fn (string $table, string $column, array $where = []) => DB::table($table)->whereIn($column, $ids)->where($where)->groupBy($column)->selectRaw("$column as account_id, count(*) as total")->pluck('total', 'account_id');
        $litres = fn (string $column) => DB::table('milk_sales')->whereIn($column, $ids)->where('status', 'accepted')->groupBy($column)->selectRaw("$column as account_id, sum(quantity) as total")->pluck('total', 'account_id');

        $members = $count('account_memberships', 'account_id', ['status' => 'active']);
        $suppliers = $count('suppliers_customers', 'customer_account_id', ['relationship_status' => 'active']);
        $customers = $count('suppliers_customers', 'supplier_account_id', ['relationship_status' => 'active']);
        $sales = $litres('supplier_account_id');
        $collections = $litres('customer_account_id');
        $districts = $this->districtNames($ids);

        return collect($ids)->mapWithKeys(fn ($id) => [$id => [
            'members' => (int) ($members[$id] ?? 0), 'suppliers' => (int) ($suppliers[$id] ?? 0), 'customers' => (int) ($customers[$id] ?? 0),
            'sales' => (float) ($sales[$id] ?? 0), 'collections' => (float) ($collections[$id] ?? 0), 'district' => $districts[$id] ?? null,
        ]])->all();
    }

    /**
     * District per MCC, from the best record available: the account's own district, else the district saved on its onboarding
     * record (an id, or the place name older records hold), else the district on an active MCC member's profile. Blank when none is recorded.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private function districtNames(array $ids): array
    {
        $isId = fn ($v) => is_string($v) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $v) === 1;
        $names = DB::table('accounts as a')->join('locations as l', 'l.id', '=', 'a.operational_district_id')->whereIn('a.id', $ids)->pluck('l.name', 'a.id')->all();

        $saved = [];
        foreach (DB::table('mcc_onboarding_submissions')->whereIn('linked_account_id', $ids)->orderBy('created_at')->get(['linked_account_id', 'location_district_id', 'section_payload']) as $row) {
            $value = $row->location_district_id ?: (json_decode((string) $row->section_payload, true)['section1Location']['districtId'] ?? null);

            if (is_string($value) && trim($value) !== '') {
                $saved[$row->linked_account_id] = trim($value);
            }
        }
        $lookup = DB::table('locations')->whereIn('id', array_filter($saved, $isId))->pluck('name', 'id');

        foreach ($saved as $accountId => $value) {
            $names[$accountId] ??= $isId($value) ? ($lookup[$value] ?? null) : $value;
        }

        $missing = array_values(array_filter($ids, fn ($id) => empty($names[$id])));

        if ($missing !== []) {
            $members = DB::table('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->whereIn('ua.account_id', $missing)->where('ua.status', 'active')->where('u.account_type', 'mcc')
                ->whereNotNull('u.district')->where('u.district', '!=', '')->orderBy('ua.created_at')->get(['ua.account_id', 'u.district']);

            foreach ($members as $m) {
                $names[$m->account_id] ??= $m->district;
            }
        }

        return array_filter($names);
    }

    private function exportDirectory(Request $request, $query, AuditLogger $audit)
    {
        $audit->record('platform_accounts_exported', 'account', '*', $request->user(), ['directory' => $request->query('directory')]);
        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [__('admin.name'), __('admin.code'), __('admin.status'), __('admin.members'), __('admin.suppliers'), __('admin.customers'), __('admin.sales_litres'), __('admin.collections_litres'), __('admin.district')]);
            $query->chunk(200, function ($chunk) use ($out, $safe) {
                $stats = $this->directoryStats($chunk->pluck('id')->all());
                foreach ($chunk as $a) {
                    $x = $stats[$a->id];
                    fputcsv($out, [$safe($a->name), $safe($a->code), $a->status->value, $x['members'], $x['suppliers'], $x['customers'], $x['sales'], $x['collections'], $safe($x['district'])]);
                }
            });
            fclose($out);
        }, 'mcc-directory-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function show(Request $request, Account $account, MccOnboardingWizard $wizard, MccAnalyticsService $analytics, AuditLogger $audit)
    {
        $members = DB::table('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->leftJoin('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.account_id', $account->getKey())->orderBy('u.first_name')
            ->get(['u.first_name', 'u.last_name', 'u.email', 'ua.status', 'r.name as role']);

        $data = ['account' => $account, 'members' => $members];

        // The onboarding record is personal and business data: shown only to staff who may review onboarding.
        if ($request->user()->can('platform.onboarding.review')) {
            $isMcc = Account::query()->whereKey($account->getKey())->collectionCentres()->exists();
            $submission = MccOnboardingSubmission::query()->where('linked_account_id', $account->getKey())->latest('created_at')->first();
            $data['isMcc'] = $isMcc;

            if ($submission !== null) {
                $audit->record('platform.onboarding_viewed', 'mcc_onboarding_submissions', (string) $submission->getKey(), $request->user(), ['via' => 'account']);
                $data += ['submission' => $submission, 'details' => $wizard->details($wizard->payloadOf($submission))];
            }
        }

        // Business totals of one MCC need the separate analytics permission (aggregates only, no named records).
        if ($request->user()->can('platform.analytics.view') && Account::query()->whereKey($account->getKey())->collectionCentres()->exists()) {
            $data['analytics'] = $analytics->build($account, $analytics->normalise($account, $request->query('month')));
            $audit->record('platform.mcc_analytics_viewed', 'account', (string) $account->getKey(), $request->user(), ['month' => $data['analytics']['month']]);
        }

        return view('admin.account', $data);
    }

    /** Basic details of an MCC that has no onboarding record: its name and district. Everything else lives on the onboarding record. */
    public function edit(Account $account)
    {
        $districts = DB::table('locations')->where('location_type', 'DISTRICT')->orderBy('name')->get(['id', 'name']);

        return view('admin.account-edit', ['account' => $account, 'districts' => $districts]);
    }

    public function update(Request $request, Account $account, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:150'], 'operational_district_id' => ['nullable', 'uuid', Rule::exists('locations', 'id')->where('location_type', 'DISTRICT')]]);
        $changed = array_keys(array_filter(['name' => $data['name'] !== $account->name, 'operational_district_id' => ($data['operational_district_id'] ?? null) !== $account->operational_district_id]));

        $account->forceFill(['name' => $data['name'], 'operational_district_id' => $data['operational_district_id'] ?? null, 'updated_by' => $request->user()->getKey()])->save();
        $audit->record('platform.account_edited', 'account', (string) $account->getKey(), $request->user(), ['fields' => $changed]);

        return redirect()->route('platform.accounts.show', $account->getKey())->with('status', __('crud.messages.updated'));
    }

    public function status(Request $request, Account $account, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AccountStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $admin->setAccountStatus($request->user(), $account, AccountStatus::from($data['status']), $data['reason']);

        return back()->with('status', __('crud.messages.updated'));
    }
}
