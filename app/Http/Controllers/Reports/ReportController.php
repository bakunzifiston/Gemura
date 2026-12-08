<?php

namespace App\Http\Controllers\Reports;

use App\Authorization\ActiveAccountContext;
use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\ReportExporter;
use App\Services\Reports\ReportRegistry;
use App\Services\Reports\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportRegistry $registry, private readonly ReportService $reports) {}

    public function index(): View
    {
        return view('reports.index', ['slugs' => $this->registry->viewable(), 'registry' => $this->registry]);
    }

    public function show(Request $request, string $report): View
    {
        $this->guard($report, false);
        [$params, $data] = $this->build($request, $report);

        return view('reports.show', [
            'slug' => $report, 'data' => $data, 'tableRows' => $this->tableRows($data), 'params' => $params, 'def' => $this->registry->all()[$report],
            'canExport' => $this->registry->canExport($report), 'assets' => $report === 'cash-movements' ? $this->reports->assetAccounts() : collect(),
        ]);
    }

    public function export(Request $request, string $report, string $format, AuditLogger $audit, ReportExporter $exporter): StreamedResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        $this->guard($report, true);
        [$params, $data] = $this->build($request, $report);

        $header = array_map(fn ($c) => __('reports.cols.'.$c['key']), $data['columns']);
        $numeric = array_map(fn ($c) => in_array($c['format'], ['money', 'qty', 'int'], true), $data['columns']);
        $rows = array_map(fn ($r) => array_map(fn ($c) => $r['cells'][$c['key']] ?? '', $data['columns']), $this->tableRows($data, true));
        // Notes that qualify the figures (e.g. provisional ledger owners) travel with the file, not only with the screen.
        $notes = array_map(fn ($n) => [__('reports.notes.'.$n), ...array_fill(0, max(count($header) - 1, 0), '')], $data['notes'] ?? []);
        $rows = [...$rows, ...$notes];

        $audit->record('report.exported', 'reports', $report, $request->user(), ['format' => $format, 'account_id' => app(ActiveAccountContext::class)->accountId()] + array_filter($params, fn ($v) => $v !== null));
        $name = $report.'-'.now()->format('Ymd');

        return $format === 'csv' ? $exporter->csv($name, $header, $rows) : $exporter->xlsx($name, __('reports.titles.'.$report), $header, $rows, $numeric);
    }

    private function guard(string $slug, bool $export): void
    {
        abort_unless($this->registry->exists($slug), 404);
        abort_unless($export ? $this->registry->canExport($slug) : $this->registry->canView($slug), 403);
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private function build(Request $request, string $slug): array
    {
        $params = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'accounts' => ['nullable', 'array', 'max:20'], 'accounts.*' => ['uuid'],
        ]);
        $from = $this->reports->asDate($params['from'] ?? null, false);
        $to = $this->reports->asDate($params['to'] ?? null, true);

        $data = match ($slug) {
            'income-statement' => $this->reports->incomeStatement($from, $to),
            'balance-sheet' => $this->reports->balanceSheet($to),
            'cash-movements' => $this->reports->cashMovements($from, $to, $params['accounts'] ?? []),
            'milk-production' => $this->reports->milkProduction($from, $to),
            'milk-sales' => $this->reports->milkSales($from, $to),
            'payroll-summary' => $this->reports->payrollSummary($from, $to),
            'inventory-valuation' => $this->reports->inventoryValuation(),
            'orders-summary' => $this->reports->ordersSummary($from, $to),
        };

        return [$params, $data];
    }

    /**
     * Body rows followed by total rows, with translatable text values translated.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{cells: array<string, mixed>, total: bool}>
     */
    private function tableRows(array $data, bool $raw = false): array
    {
        $tr = fn ($v) => is_string($v) && trans()->has('reports.values.'.$v) ? __('reports.values.'.$v) : $v;
        $out = [];

        foreach ($data['rows'] as $row) {
            $out[] = ['cells' => array_map($tr, $row), 'total' => false];
        }

        if (($data['totals'] ?? null) !== null) {
            $extra = $data['totals']['extra'] ?? [];
            $out[] = ['cells' => array_map($tr, array_diff_key($data['totals'], ['extra' => 1])), 'total' => true];

            foreach ($extra as $e) {
                $out[] = ['cells' => array_map($tr, $e), 'total' => true];
            }
        }

        return $out;
    }
}
