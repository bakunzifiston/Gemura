<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AccountingTransaction;
use App\Models\ChartOfAccount;
use App\Services\Finance\LedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LedgerController extends Controller
{
    public function trialBalance(Request $request, LedgerService $ledger): View
    {
        $this->authorize('viewAny', AccountingTransaction::class);
        [$from, $to] = $this->range($request);

        return view('accounting.trial-balance', ['report' => $ledger->trialBalance($from, $to), 'from' => $from, 'to' => $to, 'canExport' => Gate::allows('account.can', 'accounting.export')]);
    }

    public function account(Request $request, ChartOfAccount $chart, LedgerService $ledger): View
    {
        $this->authorize('viewAny', AccountingTransaction::class);
        [$from, $to] = $this->range($request);

        return view('accounting.ledger-account', ['chart' => $chart, 'activity' => $ledger->accountActivity($chart, $from, $to), 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, LedgerService $ledger): StreamedResponse
    {
        $this->authorize('viewAny', AccountingTransaction::class);
        abort_unless(Gate::allows('account.can', 'accounting.export'), 403);
        [$from, $to] = $this->range($request);
        $report = $ledger->trialBalance($from, $to);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['code', 'name', 'type', 'debit', 'credit', 'balance_debit', 'balance_credit']);

            foreach ($report['rows'] as $r) {
                fputcsv($out, array_map([$this, 'safeCell'], [$r->code, $r->name, $r->account_type, $r->debit, $r->credit, $r->balance_debit, $r->balance_credit]));
            }

            fputcsv($out, ['', 'TOTAL', '', '', '', $report['debits'], $report['credits']]);

            if (($report['unverified']['count'] ?? 0) > 0) {
                fputcsv($out, ['NOTE', $this->safeCell(__('accounting.ownership_unverified', ['count' => $report['unverified']['count'], 'amount' => number_format((float) $report['unverified']['amount'], 2)]))]);
            }

            fclose($out);
        }, 'trial-balance.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralises spreadsheet formula injection in exported text. */
    public function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value) ? "'".$value : $value;
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function range(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);

        return [
            isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null,
            isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null,
        ];
    }
}
