<?php

namespace App\Services\Reports;

use App\Models\Account;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate analysis of ONE MCC for platform staff: litres collected from suppliers, litres sold on, rejections, value and the number
 * of suppliers. Totals only: no supplier, customer or sale is named. Only ACCEPTED sales count as litres and value; the rejection rate
 * is rejected litres / (accepted + rejected litres) of the milk the MCC received.
 */
class MccAnalyticsService
{
    /** The latest month in which the MCC bought or sold milk, so the first view is never an empty "this month". */
    public function defaultMonth(Account $account): string
    {
        $latest = DB::table('milk_sales')->where('status', 'accepted')->where('sale_at', '<=', now())->where('sale_at', '>=', '2000-01-01')
            ->where(fn ($q) => $q->where('customer_account_id', $account->getKey())->orWhere('supplier_account_id', $account->getKey()))->max('sale_at');

        return $latest ? Carbon::parse($latest)->format('Y-m') : now()->format('Y-m');
    }

    public function normalise(Account $account, ?string $month): string
    {
        return $month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 && $month <= now()->format('Y-m') ? $month : $this->defaultMonth($account);
    }

    /**
     * @return array{month: string, kpis: list<array<string, mixed>>, charts: list<array<string, mixed>>}
     */
    public function build(Account $account, string $month): array
    {
        $id = (string) $account->getKey();
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $priorStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
        $priorEnd = $priorStart->copy()->endOfMonth();

        $collected = $this->litres($id, 'customer_account_id', 'accepted', $start, $end);
        $sold = $this->litres($id, 'supplier_account_id', 'accepted', $start, $end);
        $rejected = $this->litres($id, 'customer_account_id', 'rejected', $start, $end);
        $rate = $this->rate($rejected, $collected);
        $priorRate = $this->rate($this->litres($id, 'customer_account_id', 'rejected', $priorStart, $priorEnd), $this->litres($id, 'customer_account_id', 'accepted', $priorStart, $priorEnd));
        $value = $this->value($id, $start, $end);

        $delivering = (int) $this->sales($id, 'customer_account_id', 'accepted', $start, $end)->distinct()->count('supplier_account_id');
        $deliveringPrior = (int) $this->sales($id, 'customer_account_id', 'accepted', $priorStart, $priorEnd)->distinct()->count('supplier_account_id');
        $suppliers = (int) DB::table('suppliers_customers')->where('customer_account_id', $id)->where('relationship_status', 'active')->count();

        $kpis = [
            $this->kpi('collected', number_format($collected).' L', 'drop', $this->trend($collected, $this->litres($id, 'customer_account_id', 'accepted', $priorStart, $priorEnd), true)),
            $this->kpi('sold', number_format($sold).' L', 'truck', $this->trend($sold, $this->litres($id, 'supplier_account_id', 'accepted', $priorStart, $priorEnd), true)),
            $this->kpi('rejection', number_format($rate, 2).'%', 'flag', $this->trendPoints($rate, $priorRate)),
            $this->kpi('value', number_format($value).' RWF', 'cash', $this->trend($value, $this->value($id, $priorStart, $priorEnd), true)),
            $this->kpi('suppliers', number_format($suppliers), 'users', null),
            $this->kpi('delivering', number_format($delivering), 'farm', $this->trend((float) $delivering, (float) $deliveringPrior, true)),
        ];

        return ['month' => $month, 'kpis' => $kpis, 'charts' => [$this->monthlyChart($id, $start), $this->outcomeChart($collected, $rejected), $this->dailyChart($id, $start, $end)]];
    }

    private function sales(string $id, string $side, string $status, Carbon $from, Carbon $to)
    {
        return DB::table('milk_sales')->where($side, $id)->where('status', $status)->whereBetween('sale_at', [$from, $to]);
    }

    private function litres(string $id, string $side, string $status, Carbon $from, Carbon $to): float
    {
        return (float) $this->sales($id, $side, $status, $from, $to)->sum('quantity');
    }

    private function value(string $id, Carbon $from, Carbon $to): float
    {
        return (float) $this->sales($id, 'customer_account_id', 'accepted', $from, $to)->sum(DB::raw('round(quantity * unit_price, 2)'));
    }

    private function rate(float $rejected, float $accepted): float
    {
        return $rejected + $accepted > 0 ? round($rejected / ($rejected + $accepted) * 100, 2) : 0.0;
    }

    private function monthlyChart(string $id, Carbon $start): array
    {
        $months = collect(range(5, 0))->map(fn ($i) => $start->copy()->subMonthsNoOverflow($i));
        $in = $months->map(fn (Carbon $m) => round($this->litres($id, 'customer_account_id', 'accepted', $m->copy()->startOfMonth(), $m->copy()->endOfMonth()), 1))->all();
        $out = $months->map(fn (Carbon $m) => round($this->litres($id, 'supplier_account_id', 'accepted', $m->copy()->startOfMonth(), $m->copy()->endOfMonth()), 1))->all();

        return $this->chart('monthly', 'bar', $months->map(fn (Carbon $m) => $m->translatedFormat('M Y'))->all(), [['label' => __('dashboard.mcc.collected'), 'data' => $in], ['label' => __('dashboard.mcc.sold'), 'data' => $out]], array_sum($in) + array_sum($out) === 0.0);
    }

    private function dailyChart(string $id, Carbon $start, Carbon $end): array
    {
        $byDay = $this->sales($id, 'customer_account_id', 'accepted', $start, $end)->selectRaw('extract(day from sale_at)::int as d, sum(quantity) as total')->groupBy('d')->pluck('total', 'd');
        $days = range(1, $start->daysInMonth);
        $data = array_map(fn ($d) => round((float) ($byDay[$d] ?? 0), 1), $days);

        return $this->chart('daily', 'line', array_map('strval', $days), [['label' => __('dashboard.mcc.collected'), 'data' => $data]], array_sum($data) === 0.0);
    }

    private function outcomeChart(float $accepted, float $rejected): array
    {
        return $this->chart('outcome', 'doughnut', [__('dashboard.mcc.accepted'), __('dashboard.mcc.rejected')], [['label' => __('dashboard.mcc.outcome'), 'data' => [round($accepted, 1), round($rejected, 1)]]], $accepted + $rejected <= 0);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{label: string, data: list<int|float>}>  $sets
     */
    private function chart(string $key, string $type, array $labels, array $sets, bool $empty): array
    {
        $palette = ['#024bad', '#37b5fa', '#f59e0b', '#0f766e'];

        return ['key' => $key, 'title' => __('dashboard.mcc.chart_'.$key), 'hint' => __('dashboard.mcc.chart_'.$key.'_hint'), 'empty' => $empty, 'config' => ['type' => $type, 'data' => ['labels' => $labels, 'datasets' => array_map(fn ($s, $i) => [
            'label' => $s['label'], 'data' => $s['data'], 'borderColor' => $type === 'doughnut' ? '#ffffff' : $palette[$i % 4],
            'backgroundColor' => $type === 'doughnut' ? ['#024bad', '#f59e0b'] : ($type === 'line' ? $palette[$i % 4].'22' : $palette[$i % 4]),
        ], $sets, array_keys($sets))]]];
    }

    private function kpi(string $key, string $value, string $icon, ?array $trend): array
    {
        return ['label' => __('dashboard.mcc.'.$key), 'value' => $value, 'icon' => $icon, 'href' => null, 'hint' => null, 'trend' => $trend];
    }

    /** @return array{text: string, tone: string} */
    private function trend(float $now, float $prior, bool $upIsGood): array
    {
        if ($prior <= 0.0) {
            return ['text' => $now > 0 ? __('dashboard.pkpi.new') : __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        $pct = ($now - $prior) / $prior * 100;

        if (abs($pct) < 0.05) {
            return ['text' => __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        return ['text' => __('dashboard.pkpi.vs_prior', ['value' => ($pct > 0 ? '+' : '-').number_format(abs($pct), 1).'%']), 'tone' => ($pct > 0) === $upIsGood ? 'success' : 'danger'];
    }

    /** @return array{text: string, tone: string} an increase of the rejection rate is bad */
    private function trendPoints(float $now, float $prior): array
    {
        $delta = $now - $prior;

        if (abs($delta) < 0.005) {
            return ['text' => __('dashboard.pkpi.flat'), 'tone' => 'neutral'];
        }

        return ['text' => __('dashboard.pkpi.vs_prior', ['value' => ($delta > 0 ? '+' : '-').number_format(abs($delta), 2).' pt']), 'tone' => $delta > 0 ? 'danger' : 'success'];
    }
}
