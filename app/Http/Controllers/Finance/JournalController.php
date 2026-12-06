<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AccountingTransaction;
use App\Models\ChartOfAccount;
use App\Models\Farm;
use App\Rules\ExistsInActiveAccount;
use App\Services\Finance\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', AccountingTransaction::class);

        $old = array_values((array) old('lines', []));

        return view('accounting.journal-create', [
            'rows' => 12, 'shown' => max(2, count(array_filter($old, fn ($l) => array_filter((array) $l)))), 'old' => $old,
            'chart' => ChartOfAccount::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'account_type']),
            'farms' => Farm::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, JournalService $journal): RedirectResponse
    {
        $this->authorize('create', AccountingTransaction::class);

        // Blank rows of the form are not lines.
        $request->merge(['lines' => collect($request->input('lines', []))->filter(fn ($l) => is_array($l) && array_filter($l, fn ($v) => $v !== null && $v !== ''))->values()->all()]);

        $data = Validator::make($request->all(), [
            'transaction_date' => ['required', 'date', 'before_or_equal:'.now()->addDays((int) config('finance.max_future_days'))->toDateString().' 23:59:59'],
            'description' => ['nullable', 'string', 'max:480'],
            'farm_id' => ['nullable', new ExistsInActiveAccount(Farm::class)],
            'dairy_share_pct' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'cost_tags' => ['nullable', 'string', 'max:400'],
            'lines' => ['required', 'array', 'min:2', 'max:100'],
            'lines.*.account_id' => ['required', 'uuid'],
            'lines.*.debit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'lines.*.credit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $tags = array_slice(array_filter(array_map('trim', explode(',', (string) ($data['cost_tags'] ?? '')))), 0, 10);

        $tx = $journal->post([
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null,
            'farm_id' => $data['farm_id'] ?? null,
            'dairy_share_pct' => $data['dairy_share_pct'] ?? null,
            'cost_tags' => $tags,
        ], array_values($data['lines']), $request->user());

        return redirect()->route('journal.show', $tx)->with('status', __('accounting.posted'));
    }

    public function reverse(Request $request, AccountingTransaction $transaction, JournalService $journal): RedirectResponse
    {
        $this->authorize('reverse', $transaction);
        $data = $request->validate(['reason' => ['required', 'string', 'max:400']]);

        $reversal = $journal->reverse($transaction, $data['reason'], $request->user());

        return redirect()->route('journal.show', $reversal)->with('status', __('accounting.reversed'));
    }
}
