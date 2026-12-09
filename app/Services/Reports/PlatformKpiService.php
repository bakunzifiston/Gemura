<?php

namespace App\Services\Reports;

use App\Services\Recovery\TestRecords;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The platform administrator's month overview: MCCs, registered users, litres, rejection rate, milk value and loans, each with its
 * change against the prior month. Everything is an AGGREGATE over all accounts (no row of any account is shown). Test and demo accounts
 * are left out. The business figures (litres, rejection, value, loans) need the separate permission `platform.analytics.view`.
 *
 * Definitions: an MCC is an active tenant account with an active MCC-kind member, an operational profile, gate deliveries or an approved onboarding record. Litres and
 * value count ACCEPTED sales dated in the month; the rejection rate is rejected litres / (accepted + rejected litres) of sales dated in
 * the month; loans outstanding is principal minus repayments dated up to the end of the month.
 */
class PlatformKpiService
{
    public function __construct(private readonly TestRecords $tests) {}

    /** The latest month that has milk sales (so the first view is never an empty "this month"), or the current month. */
    public function defaultMonth(): string
    {
        $latest = DB::table('milk_sales')->where('status', 'accepted')->where('sale_at', '<=', now())->where('sale_at', '>=', '2000-01-01')
            ->whereNotIn('supplier_account_id', $this->excluded())->whereNotIn('customer_account_id', $this->excluded())->max('sale_at');

        return $latest ? Carbon::parse($latest)->format('Y-m') : now()->format('Y-m');
    }

    public function normalise(?string $month): string
    {
        return $month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 && $month <= now()->format('Y-m') ? $month : $this->defaultMonth();
    }

    /**
     * @return list<array{key: string, label: string, value: string, icon: string, hint: ?string, trend: array{text: string, tone: string}, href: ?string}>
     */
    public function cards(string $month, bool $business): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $priorStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
        $priorEnd = $priorStart->copy()->endOfMonth();
        $cards = [];

        $mccNow = $this->mccCount($end);
        $mccPrior = $this->mccCount($priorEnd);
        $cards[] = $this->card('mccs', (string) number_format($mccNow), 'factory', null,
            $this->trend((float) $mccNow, (float) $mccPrior, true), route('platform.accounts.index', ['type' => 'tenant']));

        $registered = $this->users()->where('created_at', '<=', $end)->count();
        $joined = $this->users()->whereBetween('created_at', [$start, $end])->count();
        $joinedPrior = $this->users()->whereBetween('created_at', [$priorStart, $priorEnd])->count();
        $cards[] = $this->card('users', number_format($registered), 'users', null,
            $this->trend((float) $joined, (float) $joinedPrior, true), route('platform.users.index'));

        if ($business) {
            $litres = $this->litres($start, $end);
            $days = max(1, $start->isSameMonth(now()) ? now()->day : $start->daysInMonth);
            $cards[] = $this->card('litres', number_format($litres).' L', 'drop', null, $this->trend($litres, $this->litres($priorStart, $priorEnd), true), null);

            $rate = $this->rejectionRate($start, $end);
            $cards[] = $this->card('rejection', number_format($rate, 2).'%', 'flag', null,
                $this->trendPoints($rate, $this->rejectionRate($priorStart, $priorEnd)), null, $rate > (float) config('dashboard.rejection_target', 2.0));

            $value = $this->value($start, $end);
            $cards[] = $this->card('payments', $this->compact($value).' RWF', 'cash', null, $this->trend($value, $this->value($priorStart, $priorEnd), true), null);

            [$outstanding, $borrowers] = $this->loans($end);
            [$outstandingPrior] = $this->loans($priorEnd);
            $cards[] = $this->card('loans', $this->compact($outstanding).' RWF', 'coins', null, $this->trend($outstanding, $outstandingPrior, null), null);
        }

        return $cards;
    }

    // ------------------------------------------------------------------ measures

    /** @return list<string> accounts left out (test and demo) */
    private function excluded(): array
    {
        return $this->tests->accountIds() ?: ['00000000-0000-0000-0000-000000000000'];
    }

    private function users()
    {
        return DB::table('users')->whereNotIn('id', $this->tests->userIds() ?: ['00000000-0000-0000-0000-000000000000']);
    }

    private function mccQuery(Carbon $asOf)
    {
        return DB::table('accounts as a')->where('a.type', 'tenant')->where('a.status', 'active')->where('a.created_at', '<=', $asOf)->whereNotIn('a.id', $this->excluded())
            ->where(fn ($q) => $q->whereExists(fn ($s) => $s->from('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->whereColumn('ua.account_id', 'a.id')->where('ua.status', 'active')->where('u.account_type', 'mcc'))
                ->orWhereExists(fn ($s) => $s->from('mcc_operational_profiles as o')->whereColumn('o.account_id', 'a.id'))
                ->orWhereExists(fn ($s) => $s->from('mcc_gate_deliveries as g')->whereColumn('g.mcc_account_id', 'a.id'))
                ->orWhereExists(fn ($s) => $s->from('mcc_onboarding_submissions as m')->whereColumn('m.linked_account_id', 'a.id')->where('m.review_status', 'approved')));
    }

    private function mccCount(Carbon $asOf): int
    {
        return (int) $this->mccQuery($asOf)->count();
    }

    /** MCCs that bought milk or received a delivery in the month. */
    private function mccWithActivity(Carbon $start, Carbon $end): int
    {
        return (int) $this->mccQuery($end)->where(fn ($q) => $q
            ->whereExists(fn ($s) => $s->from('milk_sales as s')->whereColumn('s.customer_account_id', 'a.id')->where('s.status', 'accepted')->whereBetween('s.sale_at', [$start, $end]))
            ->orWhereExists(fn ($s) => $s->from('mcc_gate_deliveries as g')->whereColumn('g.mcc_account_id', 'a.id')->whereBetween('g.arrived_at', [$start, $end])))->count();
    }

    private function sales(Carbon $start, Carbon $end, string $status)
    {
        return DB::table('milk_sales')->where('status', $status)->whereBetween('sale_at', [$start, $end])->whereNotIn('supplier_account_id', $this->excluded())->whereNotIn('customer_account_id', $this->excluded());
    }

    private function litres(Carbon $start, Carbon $end): float
    {
        return (float) $this->sales($start, $end, 'accepted')->sum('quantity');
    }

    private function value(Carbon $start, Carbon $end): float
    {
        return (float) $this->sales($start, $end, 'accepted')->sum(DB::raw('round(quantity * unit_price, 2)'));
    }

    private function rejectionRate(Carbon $start, Carbon $end): float
    {
        $rejected = (float) $this->sales($start, $end, 'rejected')->sum('quantity');
        $total = $rejected + $this->litres($start, $end);

        return $total > 0 ? round($rejected / $total * 100, 2) : 0.0;
    }

    /** @return array{0: float, 1: int} outstanding and number of borrowers with something outstanding at the end of the month */
    private function loans(Carbon $asOf): array
    {
        $rows = DB::select('select l.id, coalesce(l.borrower_account_id::text, l.borrower_name, l.id::text) as borrower, l.principal - coalesce((select sum(r.amount) from loan_repayments r where r.loan_id = l.id and r.repayment_date <= ?), 0) as outstanding
            from loans l where l.disbursement_date <= ? and l.lender_account_id not in ('.implode(',', array_fill(0, count($this->excluded()), '?')).')', [$asOf, $asOf, ...$this->excluded()]);
        $open = array_filter($rows, fn ($r) => (float) $r->outstanding > 0.004);

        return [(float) array_sum(array_map(fn ($r) => (float) $r->outstanding, $open)), count(array_unique(array_map(fn ($r) => $r->borrower, $open)))];
    }

    // ------------------------------------------------------------------ presentation

    private function card(string $key, string $value, string $icon, ?string $hint, array $trend, ?string $href, bool $warn = false): array
    {
        return ['key' => $key, 'label' => __('dashboard.pkpi.'.$key), 'value' => $value, 'icon' => $icon, 'hint' => $hint, 'trend' => $trend + ['warn' => $warn], 'href' => $href];
    }

    /**
     * Percentage change against the prior month.
     *
     * @param  bool|null  $upIsGood  true: growth is good, false: bad, null: neutral
     * @return array{text: string, tone: string}
     */
    private function trend(float $now, float $prior, ?bool $upIsGood): array
    {
        if ($prior <= 0.0) {
            return ['text' => $now > 0 ? __('dashboard.pkpi.new') : __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        $pct = ($now - $prior) / $prior * 100;

        if (abs($pct) < 0.05) {
            return ['text' => __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        $tone = $upIsGood === null ? 'neutral' : (($pct > 0) === $upIsGood ? 'success' : 'danger');

        return ['text' => __('dashboard.pkpi.vs_prior', ['value' => ($pct > 0 ? '+' : '-').number_format(abs($pct), 1).'%']), 'tone' => $tone];
    }

    /** @return array{text: string, tone: string} change of a percentage, in points (an increase of the rejection rate is bad) */
    private function trendPoints(float $now, float $prior): array
    {
        $delta = $now - $prior;

        if (abs($delta) < 0.005) {
            return ['text' => __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        return ['text' => __('dashboard.pkpi.vs_prior', ['value' => ($delta > 0 ? '+' : '-').number_format(abs($delta), 2).' pt']), 'tone' => $delta > 0 ? 'danger' : 'success'];
    }

    private function compact(float $n): string
    {
        return match (true) {
            $n >= 1_000_000_000 => number_format($n / 1_000_000_000, 1).'B',
            $n >= 1_000_000 => number_format($n / 1_000_000, 1).'M',
            $n >= 1_000 => number_format($n / 1_000, 1).'K',
            default => number_format($n),
        };
    }
}
