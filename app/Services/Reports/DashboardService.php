<?php

namespace App\Services\Reports;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Enums\AnimalStatus;
use App\Enums\FarmStatus;
use App\Enums\PigBatchStatus;
use App\Enums\PoultryFlockStatus;
use App\Models\AccountingTransactionEntry;
use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Farm;
use App\Models\FeedPost;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccOnboardingSubmission;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Models\Notification;
use App\Models\Order;
use App\Models\PayrollRun;
use App\Models\PigBatch;
use App\Models\PoultryFlock;
use App\Models\Product;
use App\Models\RegionalSupervisorDistrict;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Services\Farm\HealthReminderService;
use App\Services\Market\MarketplaceService;
use App\Services\Recovery\TestRecords;
use App\Support\AccountProfile;
use App\Support\StatusTone;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Builds the dashboard of the signed-in user. Nothing is role-named: every block is gated by the permission it needs,
 * and the order of blocks follows what the user mainly does (platform administration, milk collection centre, farm).
 * Tenant blocks read scoped models only; platform blocks read platform-level tables only (never business records).
 *
 * @phpstan-type Kpi array{label: string, value: string, icon: string, href: ?string, hint: ?string}
 */
class DashboardService
{
    /** @var list<array<string, mixed>> */
    private array $kpis = [];

    /** @var list<array<string, mixed>> */
    private array $charts = [];

    /** @var list<array<string, mixed>> */
    private array $lists = [];

    /** @var list<array<string, mixed>> */
    private array $alerts = [];

    /** 'farm' or 'mcc': decides which block leads and which commercial blocks the other one hides. */
    private string $primary = 'farm';

    /** The month (YYYY-MM) of the platform overview, or null when the page has none. */
    private ?string $month = null;

    public function __construct(private readonly PermissionService $permissions) {}

    /**
     * @return array{profile: string, kpis: list<array<string, mixed>>, charts: list<array<string, mixed>>, lists: list<array<string, mixed>>, alerts: list<array<string, mixed>>}
     */
    public function build(User $user, bool $platformOnly = false): array
    {
        $this->kpis = $this->charts = $this->lists = $this->alerts = [];
        $platform = $this->isPlatform($user);
        $context = app(ActiveAccountContext::class);
        $tenant = ! $platformOnly && $context->accountId() !== null && ! $context->isSupport() && DB::table('accounts')->where('id', $context->accountId())->value('type') !== 'admin';
        $mcc = $tenant && $this->can('mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations');
        $this->primary = $mcc ? 'mcc' : 'farm';

        if ($platform) {
            $this->platform();
        }

        if ($tenant) {
            // The leading profile always shows; the other one only when the account really has that kind of data, so an MCC does not
            // see a wall of empty farm cards and a farmer does not see empty collection-centre cards.
            if ($mcc) {
                $this->mcc();
                $this->hasFarmData() && $this->farm();
            } else {
                $this->farm();
                $this->hasMccData() && $this->mcc();
            }

            $this->finance();
            $this->inventory();
            $this->pendingSales();
            $this->salesNeedingReview();
        }

        $this->alerts();

        return [
            'profile' => $platform && ! $tenant ? 'platform' : ($mcc ? 'mcc' : 'farm'),
            'kpis' => $this->kpis, 'charts' => $this->charts, 'lists' => $this->lists, 'alerts' => $this->alerts, 'month' => $this->month,
        ];
    }

    // ------------------------------------------------------------------ farm

    private function farm(): void
    {
        $active = $this->accountId();

        if (Gate::allows('viewAny', Farm::class)) {
            $this->kpi('home.kpi.farms', number_format(Farm::query()->where('status', FarmStatus::Active)->count()), 'farm', route('farms.index'));
        }

        if (Gate::allows('viewAny', Animal::class)) {
            $this->kpi('home.kpi.animals', number_format(Animal::query()->whereNotIn('status', [AnimalStatus::Sold, AnimalStatus::Dead, AnimalStatus::Culled])->count()), 'paw', route('animals.index'));
        }

        if (Gate::allows('viewAny', PoultryFlock::class)) {
            $this->kpi('home.kpi.poultry', number_format((int) PoultryFlock::query()->where('status', PoultryFlockStatus::Active)->sum('current_head_count')), 'egg', route('poultry.index'));
        }

        if (Gate::allows('viewAny', PigBatch::class)) {
            $this->kpi('home.kpi.pigs', number_format((int) PigBatch::query()->where('status', PigBatchStatus::Active)->sum('current_head_count')), 'paw', route('pigs.index'));
        }

        if ($this->can('milk_production.view')) {
            $from = now()->subDays(29)->toDateString();
            $rows = MilkProduction::query()->where('production_date', '>=', $from)->selectRaw('production_date::text as d, sum(quantity_litres) as l')->groupBy('d')->pluck('l', 'd');
            $days = collect(range(29, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
            $week = $days->slice(-7)->sum(fn ($d) => (float) ($rows[$d] ?? 0));
            $this->kpi('dashboard.kpi.litres_7d', number_format($week, 1).' L', 'drop', route('milk-production.index'), __('dashboard.kpi.today', ['value' => number_format((float) ($rows[now()->toDateString()] ?? 0), 1).' L']));
            $this->chart('production', 'dashboard.charts.production', 'dashboard.charts.production_hint', 'line', $days->map(fn ($d) => Carbon::parse($d)->translatedFormat('d M'))->all(), [['label' => 'dashboard.kpi.litres', 'data' => $days->map(fn ($d) => round((float) ($rows[$d] ?? 0), 2))->all()]], $rows->isEmpty());
        }

        if ($this->primary === 'farm' && $this->can('view_sales')) {
            $owed = MilkSale::query()->where('status', 'accepted')->where('supplier_account_id', $active)->selectRaw('coalesce(sum(round(quantity * unit_price, 2) - amount_paid), 0) as o')->value('o');
            $this->kpi('dashboard.kpi.owed_to_you', $this->money($owed), 'wallet', route('milk-sales.index'));

            $months = $this->months();
            $rows = MilkSale::query()->where('status', 'accepted')->where('sale_at', '>=', now()->startOfMonth()->subMonths(5))
                ->selectRaw("to_char(sale_at, 'YYYY-MM') as m, sum(case when supplier_account_id = ? then round(quantity * unit_price, 2) else 0 end) as sold", [$active])->groupBy('m')->pluck('sold', 'm');
            $this->chart('sales', 'dashboard.charts.sales', 'dashboard.charts.sales_hint', 'bar', $months->all(), [['label' => 'dashboard.kpi.sold', 'data' => $months->map(fn ($m) => round((float) ($rows[$m] ?? 0), 2))->all()]], $rows->isEmpty());

            $recent = MilkSale::query()->join('accounts as a', 'a.id', '=', 'milk_sales.customer_account_id')->where('milk_sales.supplier_account_id', $active)
                ->orderByDesc('milk_sales.sale_at')->limit(5)->get(['milk_sales.id', 'milk_sales.sale_at', 'milk_sales.status', 'milk_sales.quantity', 'milk_sales.unit_price', 'a.name as customer']);
            $this->list('recent-sales', 'dashboard.lists.recent_sales', route('milk-sales.index'), 'dashboard.empty.sales', $recent->map(fn ($s) => [
                'primary' => $s->customer, 'secondary' => Carbon::parse($s->sale_at)->format('Y-m-d').' · '.number_format((float) $s->quantity, 1).' L',
                'meta' => $this->money(MilkSale::lineTotal($s->quantity, $s->unit_price)), 'badge' => $this->badge('MilkSaleStatus', $s->status), 'href' => route('milk-sales.show', $s->id),
            ])->all());
        }

        if (Gate::allows('viewAny', Animal::class)) {
            $due = app(HealthReminderService::class)->open(7)->take(5);
            $this->list('health', 'dashboard.lists.health', route('animal-health.index'), 'dashboard.empty.health', $due->map(fn ($h) => [
                'primary' => $h->animal?->tag_number.($h->animal?->name ? ' · '.$h->animal->name : ''), 'secondary' => __('enums.HealthEventType.'.$h->event_type->value),
                'meta' => $h->next_due_date->format('Y-m-d'), 'badge' => $h->next_due_date->isPast() ? ['text' => __('home.overdue'), 'tone' => 'danger'] : null, 'href' => route('animal-health.show', $h->getKey()),
            ])->all());

            if ($due->isNotEmpty()) {
                $this->alert($due->contains(fn ($h) => $h->next_due_date->isPast()) ? 'warning' : 'info', __('dashboard.alerts.health', ['count' => $due->count()]), route('animal-health.index'));
            }
        }

        if ($this->primary === 'farm' && $this->can('orders.view', 'orders.manage')) {
            $mine = Order::query()->where('account_id', $active)->join('accounts as a', 'a.id', '=', 'orders.seller_id')->orderByDesc('orders.created_at')->limit(5)->get(['orders.id', 'orders.status', 'orders.total_amount', 'orders.created_at', 'a.name as seller']);
            $this->kpi('dashboard.kpi.open_orders', number_format(Order::query()->where('account_id', $active)->whereIn('status', ['pending', 'processing', 'shipped'])->count()), 'cart', route('orders.index'));
            $this->list('my-orders', 'dashboard.lists.my_orders', route('orders.index'), 'dashboard.empty.orders', $mine->map(fn ($o) => [
                'primary' => $o->seller, 'secondary' => Carbon::parse($o->created_at)->format('Y-m-d'), 'meta' => $this->money($o->total_amount), 'badge' => $this->badge('OrderStatus', $o->status), 'href' => route('orders.show', $o->id),
            ])->all());

            $market = app(MarketplaceService::class)->search(null, null, 'name')->getCollection()->filter(fn ($p) => $p->account_id !== $active)->take(4);
            $this->list('market', 'dashboard.lists.market', route('marketplace.index'), 'dashboard.empty.market', $market->map(fn ($p) => [
                'primary' => $p->name, 'secondary' => $p->seller_name, 'meta' => $this->money($p->price), 'badge' => null, 'href' => route('marketplace.show', $p->id),
            ])->values()->all());
        }

        $this->community();
    }

    // ------------------------------------------------------------------ MCC

    /** Whether the active account keeps a farm: farms, animals, flocks, pig batches or milk production. */
    private function hasFarmData(): bool
    {
        return app(AccountProfile::class)->hasFarmData();
    }

    /** Whether the active account works as a collection centre: deliveries, manifests, a profile, or buying milk from suppliers. */
    private function hasMccData(): bool
    {
        $active = $this->accountId();

        return SupplierCustomer::query()->where('customer_account_id', $active)->exists() || MccGateDelivery::query()->where('mcc_account_id', $active)->exists()
            || MccMilkManifest::query()->exists() || DB::table('mcc_operational_profiles')->where('account_id', $active)->exists();
    }

    private function mcc(): void
    {
        $active = $this->accountId();
        $buying = SupplierCustomer::query()->where('customer_account_id', $active)->exists();
        $hasDeliveries = MccGateDelivery::query()->where('mcc_account_id', $active)->exists();

        // An MCC that buys milk through sales (no gate deliveries recorded) leads with what it bought, not with an empty gate figure.
        if ($buying && ! $hasDeliveries && $this->can('view_sales')) {
            $litres = MilkSale::query()->where('status', 'accepted')->where('customer_account_id', $active)->where('sale_at', '>=', now()->subDays(30))->sum('quantity');
            $this->kpi('dashboard.kpi.purchased_30d', number_format((float) $litres, 0).' L', 'truck', route('milk-sales.index', ['direction' => 'bought']));
        }

        if (($hasDeliveries || ! $buying) && $this->can('mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations')) {
            $days = collect(range(29, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
            $rows = MccGateDelivery::query()->where('arrived_at', '>=', now()->subDays(29)->startOfDay())->selectRaw('arrived_at::date::text as d, sum(gate_volume_litres) as l')->groupBy('d')->pluck('l', 'd');
            $this->kpi('dashboard.kpi.received_30d', number_format((float) $rows->sum(), 0).' L', 'truck', route('gate-deliveries.index'), __('dashboard.kpi.deliveries', ['count' => MccGateDelivery::query()->where('arrived_at', '>=', now()->subDays(29)->startOfDay())->count()]));
            $this->chart('received', 'dashboard.charts.received', 'dashboard.charts.received_hint', 'line', $days->map(fn ($d) => Carbon::parse($d)->translatedFormat('d M'))->all(), [['label' => 'dashboard.kpi.litres', 'data' => $days->map(fn ($d) => round((float) ($rows[$d] ?? 0), 2))->all()]], $rows->isEmpty());

            $uncredited = MccGateDelivery::query()->where('mcc_account_id', $active)->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('mcc_credit_events as c')->whereColumn('c.mcc_gate_delivery_id', 'mcc_gate_deliveries.id'))->count();

            if ($uncredited > 0) {
                $this->alert('info', __('dashboard.alerts.uncredited', ['count' => $uncredited]), route('gate-deliveries.index'));
            }

            $manifests = MccMilkManifest::query()->orderByDesc('created_at')->limit(5)->get(['id', 'manifest_ref', 'status', 'created_at']);
            $this->list('manifests', 'dashboard.lists.manifests', route('manifests.index'), 'dashboard.empty.manifests', $manifests->map(fn ($m) => [
                'primary' => $m->manifest_ref ?: substr($m->id, 0, 8), 'secondary' => $m->created_at->format('Y-m-d H:i'), 'meta' => null, 'badge' => $this->badge('MccMilkManifestStatus', $m->status instanceof \BackedEnum ? $m->status->value : $m->status), 'href' => route('manifests.show', $m->id),
            ])->all());
        }

        $buys = SupplierCustomer::query()->where('customer_account_id', $active)->exists();

        if ($this->can('view_suppliers')) {
            $this->kpi('dashboard.kpi.suppliers', number_format(SupplierCustomer::query()->where('customer_account_id', $active)->where('relationship_status', 'active')->count()), 'users', route('supplier-relationships.index'));
        }

        if ($buys && $this->can('view_sales')) {
            $owed = MilkSale::query()->where('status', 'accepted')->where('customer_account_id', $active)->selectRaw('coalesce(sum(round(quantity * unit_price, 2) - amount_paid), 0) as o')->value('o');
            $this->kpi('dashboard.kpi.owed_to_suppliers', $this->money($owed), 'wallet', route('milk-sales.index'));

            $months = $this->months();
            $rows = MilkSale::query()->where('status', 'accepted')->where('customer_account_id', $active)->where('sale_at', '>=', now()->startOfMonth()->subMonths(5))
                ->selectRaw("to_char(sale_at, 'YYYY-MM') as m, sum(quantity) as litres")->groupBy('m')->pluck('litres', 'm');
            $this->chart('purchases', 'dashboard.charts.purchases', 'dashboard.charts.purchases_hint', 'bar', $months->all(), [['label' => 'dashboard.kpi.litres', 'data' => $months->map(fn ($m) => round((float) ($rows[$m] ?? 0), 2))->all()]], $rows->isEmpty());

            $top = MilkSale::query()->join('accounts as a', 'a.id', '=', 'milk_sales.supplier_account_id')->where('milk_sales.customer_account_id', $active)->where('milk_sales.status', 'accepted')->where('milk_sales.sale_at', '>=', now()->subDays(30))
                ->groupBy('a.id', 'a.name')->orderByRaw('sum(milk_sales.quantity) desc')->limit(5)->selectRaw('a.name, sum(milk_sales.quantity) as litres, sum(milk_sales.quantity * milk_sales.unit_price) as amount')->get();
            $this->list('suppliers', 'dashboard.lists.top_suppliers', route('supplier-relationships.index'), 'dashboard.empty.suppliers', $top->map(fn ($t) => [
                'primary' => $t->name, 'secondary' => number_format((float) $t->litres, 1).' L', 'meta' => $this->money($t->amount), 'badge' => null, 'href' => null,
            ])->all());
        }

        if ($this->can('orders.view', 'orders.manage') && (Product::query()->exists() || Order::query()->where('orders.seller_id', $active)->exists())) {
            $pending = Order::query()->where('orders.seller_id', $active)->where('orders.status', 'pending');
            $count = (clone $pending)->count();
            $this->kpi('dashboard.kpi.pending_orders', number_format($count), 'cart', route('orders.index'));
            $rows = (clone $pending)->join('accounts as a', 'a.id', '=', 'orders.account_id')->orderBy('orders.created_at')->limit(5)->get(['orders.id', 'orders.total_amount', 'orders.created_at', 'a.name as buyer']);
            $this->list('pending-orders', 'dashboard.lists.pending_orders', route('orders.index'), 'dashboard.empty.pending_orders', $rows->map(fn ($o) => [
                'primary' => $o->buyer, 'secondary' => Carbon::parse($o->created_at)->format('Y-m-d H:i'), 'meta' => $this->money($o->total_amount), 'badge' => ['text' => __('enums.OrderStatus.pending'), 'tone' => 'warning'], 'href' => route('orders.show', $o->id),
            ])->all());

            if ($count > 0) {
                $this->alert('warning', __('dashboard.alerts.pending_orders', ['count' => $count]), route('orders.index'));
            }

            $by = Order::query()->selectRaw('status, count(*) as n')->groupBy('status')->get();
            $this->chart('orders', 'dashboard.charts.orders', 'dashboard.charts.orders_hint', 'doughnut', $by->map(fn ($r) => __('enums.OrderStatus.'.($r->status->value ?? $r->status)))->all(), [['label' => 'dashboard.kpi.orders', 'data' => $by->map(fn ($r) => (int) $r->n)->all()]], $by->isEmpty());
        }

        if ($this->can('payroll.view')) {
            $runs = PayrollRun::query()->where('account_id', $active)->orderByDesc('run_date')->limit(5)->get(['id', 'run_name', 'run_date', 'total_amount', 'status', 'period_start', 'period_end']);
            $last = $runs->first();
            $this->kpi('dashboard.kpi.last_payroll', $last ? $this->money($last->total_amount) : '—', 'cash', route('payroll-runs.index'), $last ? substr((string) $last->period_start, 0, 10).' – '.substr((string) $last->period_end, 0, 10) : null);
            $this->list('payroll', 'dashboard.lists.payroll', route('payroll-runs.index'), 'dashboard.empty.payroll', $runs->map(fn ($r) => [
                'primary' => $r->run_name ?: substr((string) $r->period_start, 0, 10).' – '.substr((string) $r->period_end, 0, 10), 'secondary' => Carbon::parse($r->run_date)->format('Y-m-d'), 'meta' => $this->money($r->total_amount), 'badge' => ['text' => (string) $r->status, 'tone' => StatusTone::for((string) $r->status)], 'href' => route('payroll-runs.show', $r->id),
            ])->all());
        }
    }

    // ------------------------------------------------------------------ shared tenant blocks

    private function finance(): void
    {
        if (! $this->can('accounting.view')) {
            return;
        }

        $months = $this->months();
        $rows = AccountingTransactionEntry::query()->join('accounting_transactions as t', 't.id', '=', 'accounting_transaction_entries.transaction_id')->join('chart_of_accounts as c', 'c.id', '=', 'accounting_transaction_entries.account_id')
            ->where('t.transaction_date', '>=', now()->startOfMonth()->subMonths(5))->whereIn('c.account_type', ['Revenue', 'Expense'])
            ->selectRaw("to_char(t.transaction_date, 'YYYY-MM') as m, sum(case when c.account_type = 'Revenue' then credit_amount - debit_amount else 0 end) as revenue, sum(case when c.account_type = 'Expense' then debit_amount - credit_amount else 0 end) as expense")->groupBy('m')->get()->keyBy('m');
        $net = $rows->reduce(fn ($c, $r) => bcadd($c, bcsub((string) $r->revenue, (string) $r->expense, 2), 2), '0.00');
        $this->kpi('dashboard.kpi.net_6m', $this->money($net), 'book', route('reports.show', 'income-statement'));
        $this->chart('finance', 'dashboard.charts.finance', 'dashboard.charts.finance_hint', 'bar', $months->all(), [
            ['label' => 'dashboard.kpi.revenue', 'data' => $months->map(fn ($m) => round((float) ($rows[$m]->revenue ?? 0), 2))->all()],
            ['label' => 'dashboard.kpi.expense', 'data' => $months->map(fn ($m) => round((float) ($rows[$m]->expense ?? 0), 2))->all()],
        ], $rows->isEmpty());
    }

    private function inventory(): void
    {
        if (! $this->can('view_inventory', 'manage_inventory')) {
            return;
        }

        $t = Product::query()->selectRaw('count(*) as n, coalesce(sum(stock_quantity * price), 0) as v, count(*) filter (where min_stock_level is not null and stock_quantity <= min_stock_level) as low')->first();
        $this->kpi('dashboard.kpi.stock_value', $this->money($t->v), 'box', route('inventory.summary'), __('dashboard.kpi.products', ['count' => number_format((int) $t->n)]));
        $this->kpi('dashboard.kpi.low_stock', number_format((int) $t->low), 'alert', route('inventory.summary'));

        $low = Product::query()->whereNotNull('min_stock_level')->whereColumn('stock_quantity', '<=', 'min_stock_level')->orderBy('stock_quantity')->limit(5)->get(['id', 'name', 'stock_quantity', 'min_stock_level']);
        $this->list('low-stock', 'dashboard.lists.low_stock', route('inventory.summary'), 'dashboard.empty.low_stock', $low->map(fn ($p) => [
            'primary' => $p->name, 'secondary' => __('dashboard.lists.min', ['value' => $p->min_stock_level]), 'meta' => (string) $p->stock_quantity, 'badge' => ['text' => __('dashboard.lists.low'), 'tone' => $p->stock_quantity === 0 ? 'danger' : 'warning'], 'href' => route('products.show', $p->id),
        ])->all());

        if ((int) $t->low > 0) {
            $this->alert('warning', __('dashboard.alerts.low_stock', ['count' => (int) $t->low]), route('inventory.summary'));
        }
    }

    /** Milk sales recorded by a supplier that wait for THIS account's decision. */
    private function salesNeedingReview(): void
    {
        if (! $this->can('view_sales')) {
            return;
        }

        $active = $this->accountId();
        $attention = fn () => MilkSale::query()->where('milk_sales.status', '!=', 'deleted')->whereRaw(MilkSale::attentionSql());

        // A collection centre keeps its sales and its collection on two pages, so it gets one alert per page; others get one.
        $pages = $this->primary === 'mcc'
            ? [['direction' => 'sold', 'count' => $attention()->where('milk_sales.supplier_account_id', $active)->count()], ['direction' => 'bought', 'count' => $attention()->where('milk_sales.customer_account_id', $active)->count()]]
            : [['direction' => null, 'count' => $attention()->count()]];

        foreach ($pages as $page) {
            if ($page['count'] > 0) {
                $this->alert('info', __($page['direction'] === 'bought' ? 'dashboard.alerts.collection_review' : 'dashboard.alerts.sales_review', ['count' => $page['count']]), route('milk-sales.index', array_filter(['review' => 1, 'direction' => $page['direction']])));
            }
        }
    }

    private function pendingSales(): void
    {
        if (! $this->can('update_sales')) {
            return;
        }

        $count = MilkSale::query()->where('status', 'pending')->where('customer_account_id', $this->accountId())->count();

        if ($count > 0) {
            $this->alert('warning', __('dashboard.alerts.pending_sales', ['count' => $count]), route('milk-sales.index', ['direction' => 'bought']));
        }
    }

    private function community(): void
    {
        $posts = FeedPost::query()->with('user:id,first_name,last_name')->where('status', 'active')->orderByDesc('created_at')->limit(3)->get();
        $this->list('community', 'dashboard.lists.community', route('feed.index'), 'dashboard.empty.community', $posts->map(fn ($p) => [
            'primary' => Str::limit((string) ($p->content ?: __('community.image')), 80), 'secondary' => $p->user?->first_name.' '.mb_substr((string) $p->user?->last_name, 0, 1).'. · '.$p->created_at->format('Y-m-d'),
            'meta' => null, 'badge' => null, 'href' => route('feed.show', $p->id),
        ])->all());
    }

    // ------------------------------------------------------------------ platform

    private function platform(): void
    {
        $user = auth()->user();
        $can = fn (string $code) => Gate::allows($code);
        $tests = app(TestRecords::class);
        $realAccounts = fn () => DB::table('accounts')->whereNotIn('id', $tests->accountIds());
        $realUsers = fn () => DB::table('users')->whereNotIn('id', $tests->userIds());

        if ($can('platform.accounts.view')) {
            // The month overview: MCCs and users always; the business aggregates only with platform.analytics.view.
            $service = app(PlatformKpiService::class);
            $this->month = $service->normalise(request()->query('month'));

            foreach ($service->cards($this->month, $can('platform.analytics.view')) as $card) {
                $this->kpis[] = ['label' => $card['label'], 'value' => $card['value'], 'icon' => $card['icon'], 'href' => $card['href'], 'hint' => $card['hint'], 'trend' => $card['trend']];
            }

            $this->kpi('dashboard.stats.accounts_active', number_format($realAccounts()->where('status', 'active')->count()), 'building', route('platform.accounts.index'), __('dashboard.stats.inactive_hint', ['count' => $realAccounts()->where('status', 'inactive')->count()]));
            $this->kpi('dashboard.stats.supervisors', number_format(RegionalSupervisorDistrict::query()->distinct('user_id')->count('user_id')), 'pin', route('platform.supervisors.index'));
            $accounts = $realAccounts()->orderByDesc('created_at')->limit(5)->get(['id', 'name', 'type', 'status', 'created_at']);
            $this->list('accounts', 'dashboard.lists.accounts', route('platform.accounts.index'), 'dashboard.empty.accounts', $accounts->map(fn ($a) => [
                'primary' => $a->name, 'secondary' => $a->type.' · '.Carbon::parse($a->created_at)->format('Y-m-d'), 'meta' => null, 'badge' => $this->badge('AccountStatus', $a->status), 'href' => route('platform.accounts.show', $a->id),
            ])->all());
        }

        if ($can('platform.users.view') || $can('platform.accounts.view')) {
            $months = $this->months();
            $rows = $realUsers()->where('created_at', '>=', now()->startOfMonth()->subMonths(5))->selectRaw("to_char(created_at, 'YYYY-MM') as m, count(*) as n")->groupBy('m')->pluck('n', 'm');
            $this->kpi('dashboard.stats.users_active', number_format($realUsers()->where('status', 'active')->count()), 'users', $can('platform.users.view') ? route('platform.users.index') : null, __('dashboard.stats.new_hint', ['count' => $realUsers()->where('created_at', '>=', now()->subDays(30))->count()]));
            $this->chart('users', 'dashboard.charts.users', 'dashboard.charts.users_hint', 'bar', $months->all(), [['label' => 'dashboard.charts.users', 'data' => $months->map(fn ($m) => (int) ($rows[$m] ?? 0))->all()]], $rows->isEmpty());
        }

        if ($can('platform.onboarding.review')) {
            $pending = MccOnboardingSubmission::query()->where('review_status', 'pending');
            $count = (clone $pending)->count();
            $this->kpi('dashboard.stats.onboarding_pending', number_format($count), 'inbox', route('platform.onboarding.index'));
            $this->list('onboarding', 'dashboard.lists.onboarding', route('platform.onboarding.index'), 'dashboard.empty.onboarding', (clone $pending)->orderBy('created_at')->limit(5)->get(['id', 'submission_code', 'business_name', 'created_at'])->map(fn ($s) => [
                'primary' => $s->business_name, 'secondary' => $s->submission_code.' · '.$s->created_at->format('Y-m-d'), 'meta' => null, 'badge' => ['text' => __('enums.MccOnboardingReviewStatus.pending'), 'tone' => 'warning'], 'href' => route('platform.onboarding.show', $s->id),
            ])->all());

            if ($count > 0) {
                $this->alert('warning', __('dashboard.alerts.onboarding', ['count' => $count]), route('platform.onboarding.index'));
            }
        }

        if ($can('platform.community.moderate')) {
            $this->kpi('dashboard.stats.hidden_posts', number_format(FeedPost::query()->whereIn('status', ['inactive', 'deleted'])->count()), 'flag', route('platform.community.index'), __('dashboard.stats.posts_hint', ['count' => FeedPost::query()->where('status', 'active')->count()]));
        }

        if ($can('platform.audit.view')) {
            $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
            $rows = AuditLog::query()->where('created_at', '>=', now()->subDays(13)->startOfDay())->selectRaw('created_at::date::text as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
            $this->chart('audit', 'dashboard.charts.audit', 'dashboard.charts.audit_hint', 'line', $days->map(fn ($d) => Carbon::parse($d)->translatedFormat('d M'))->all(), [['label' => 'dashboard.charts.audit', 'data' => $days->map(fn ($d) => (int) ($rows[$d] ?? 0))->all()]], $rows->isEmpty());
            $recent = AuditLog::query()->with('user:id,first_name,last_name')->orderByDesc('created_at')->limit(6)->get();
            $this->list('audit', 'dashboard.lists.audit', route('platform.audit.index'), 'dashboard.empty.audit', $recent->map(fn ($l) => [
                'primary' => $l->action, 'secondary' => ($l->user ? $l->user->first_name.' '.mb_substr((string) $l->user->last_name, 0, 1).'.' : '—').' · '.$l->created_at->format('Y-m-d H:i'), 'meta' => null, 'badge' => null, 'href' => null,
            ])->all());
        }

        unset($user);
    }

    // ------------------------------------------------------------------ alerts & helpers

    private function alerts(): void
    {
        $unread = Notification::query()->where('status', 'unread')->count();

        if ($unread > 0) {
            array_unshift($this->alerts, ['tone' => 'info', 'text' => __('dashboard.alerts.unread', ['count' => $unread]), 'href' => route('notifications.index')]);
        }
    }

    private function isPlatform(User $user): bool
    {
        foreach (['platform.accounts.view', 'platform.users.view', 'platform.audit.view', 'platform.community.moderate', 'platform.onboarding.review'] as $code) {
            if ($this->permissions->platformCan($user, $code)) {
                return true;
            }
        }

        return false;
    }

    private function can(string ...$codes): bool
    {
        foreach ($codes as $code) {
            if (Gate::allows('account.can', $code)) {
                return true;
            }
        }

        return false;
    }

    private function accountId(): string
    {
        return app(ActiveAccountContext::class)->requireAccountId();
    }

    /** @return Collection<int, string> last six months as YYYY-MM, oldest first */
    private function months()
    {
        return collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i)->format('Y-m'));
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 0).' RWF';
    }

    /** @return array{text: string, tone: string} */
    private function badge(string $enum, mixed $value): array
    {
        $value = $value instanceof \BackedEnum ? $value->value : (string) $value;

        return ['text' => trans()->has("enums.{$enum}.{$value}") ? __("enums.{$enum}.{$value}") : $value, 'tone' => StatusTone::for($value)];
    }

    private function kpi(string $label, string $value, string $icon, ?string $href = null, ?string $hint = null, ?array $trend = null): void
    {
        $this->kpis[] = ['label' => __($label), 'value' => $value, 'icon' => $icon, 'href' => $href, 'hint' => $hint, 'trend' => $trend];
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{label: string, data: list<int|float>}>  $sets
     */
    private function chart(string $key, string $title, string $hint, string $type, array $labels, array $sets, bool $empty): void
    {
        $palette = ['#024bad', '#37b5fa', '#f59e0b', '#0f766e', '#7c3aed', '#64748b'];
        $labels = array_map(fn ($l) => preg_match('/^\d{4}-\d{2}$/', $l) ? Carbon::createFromFormat('Y-m-d', $l.'-01')->translatedFormat('M Y') : $l, $labels);
        $this->charts[] = ['key' => $key, 'title' => __($title), 'hint' => __($hint), 'empty' => $empty, 'config' => ['type' => $type, 'data' => ['labels' => $labels, 'datasets' => array_map(fn ($s, $i) => [
            'label' => __($s['label']), 'data' => $s['data'], 'borderColor' => $type === 'doughnut' ? '#ffffff' : $palette[$i % 6],
            'backgroundColor' => $type === 'doughnut' ? array_slice($palette, 0, count($s['data'])) : ($type === 'line' ? $palette[$i % 6].'22' : $palette[$i % 6]),
        ], $sets, array_keys($sets))]]];
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function list(string $key, string $title, ?string $href, string $empty, array $rows): void
    {
        $this->lists[] = ['key' => $key, 'title' => __($title), 'href' => $href, 'empty' => __($empty), 'rows' => $rows];
    }

    private function alert(string $tone, string $text, ?string $href): void
    {
        $this->alerts[] = ['tone' => $tone, 'text' => $text, 'href' => $href];
    }
}
