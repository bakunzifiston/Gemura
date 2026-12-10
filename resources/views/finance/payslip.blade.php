<section class="mt-6 grid gap-4 sm:grid-cols-3" aria-label="{{ __('finance.payroll.amounts') }}">
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.payslips.fields.gross_amount') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->gross_amount, 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.payslips.fields.total_deductions') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->total_deductions, 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.payslips.fields.net_amount') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->net_amount, 2) }}</p></div>
</section>
@foreach (['payslip', 'payment_date', 'amount', 'loan_id'] as $key)@error($key)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
@if ($record->status === 'generated')
    @can('deduct', $record)
        @if ($extra['loans']->isNotEmpty())
            <section class="mt-6 card p-4" aria-labelledby="loan-title">
                <h2 id="loan-title" class="section-title">{{ __('finance.payroll.loan_deduction') }}</h2>
                <form method="POST" action="{{ route('payslips.deduct', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end">@csrf
                    <div><label for="loan_id" class="label">{{ __('resources.loan-repayments.fields.loan_id') }}</label>
                        <select id="loan_id" name="loan_id" class="input">
                            @foreach ($extra['loans'] as $loan)<option value="{{ $loan->id }}">{{ $loan->disbursement_date->format('Y-m-d') }} · {{ __('finance.payroll.outstanding') }} {{ number_format((float) bcsub((string) $loan->principal, (string) $loan->amount_repaid, 2), 2) }}</option>@endforeach
                        </select></div>
                    <div><label for="amount" class="label">{{ __('finance.wallet.amount') }}</label><input id="amount" name="amount" type="number" step="0.01" min="0.01" required class="input"></div>
                    <button class="btn btn-secondary">{{ __('finance.payroll.deduct') }}</button>
                </form>
            </section>
        @endif
        @if ($extra['sales']->isNotEmpty())
            <section class="mt-6 card p-4" aria-labelledby="inv-title">
                <h2 id="inv-title" class="section-title">{{ __('market.payroll.inventory_deduction') }}</h2>
                <form method="POST" action="{{ route('payslips.deduct', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end">@csrf
                    <div><label for="inventory_sale_id" class="label">{{ __('market.payroll.sale') }}</label>
                        <select id="inventory_sale_id" name="inventory_sale_id" class="input">
                            @foreach ($extra['sales'] as $sale)<option value="{{ $sale->id }}">{{ $sale->sale_date->format('Y-m-d') }} · {{ __('finance.payroll.outstanding') }} {{ number_format((float) bcsub((string) $sale->total_amount, (string) $sale->amount_paid, 2), 2) }}</option>@endforeach
                        </select>
                        @error('inventory_sale_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="inv_amount" class="label">{{ __('finance.wallet.amount') }}</label><input id="inv_amount" name="amount" type="number" step="0.01" min="0.01" required class="input"></div>
                    <button class="btn btn-secondary">{{ __('finance.payroll.deduct') }}</button>
                </form>
            </section>
        @endif
    @endcan
    @can('pay', $record)
        <section class="mt-6 card p-4">
            @if (app(\App\Services\Finance\PayrollPaymentSwitch::class)->isEnabled())
                <p class="mb-3 text-sm text-slate-600">{{ __('finance.payroll.record_only_note') }}</p>
                <form method="POST" action="{{ route('payslips.pay', $record) }}" class="flex flex-wrap items-end gap-3">@csrf
                    <div><label for="payment_date" class="label">{{ __('resources.payslips.fields.payment_date') }}</label><input id="payment_date" name="payment_date" type="datetime-local" class="input w-auto"></div>
                    <button class="btn btn-primary">{{ __('finance.payroll.pay') }}</button>
                </form>
            @else
                <div role="status" class="alert alert-warning"><x-ui.icon name="lock" class="mt-0.5 size-5 shrink-0" /><span>{{ __('finance.payroll.payments_disabled') }}</span></div>
            @endif
        </section>
    @endcan
@endif
