@php($outstandingPositive = bccomp($extra['outstanding'], '0', 2) > 0)
<section class="mt-6 grid gap-4 sm:grid-cols-3" aria-label="{{ __('dairy.sale.amounts') }}">
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.milk-sales.fields.total_amount') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['total'], 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.milk-sales.fields.amount_paid') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->amount_paid, 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.milk-sales.fields.outstanding') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['outstanding'], 2) }}</p></div>
</section>
@php($state = bccomp((string) $record->amount_paid, '0', 2) === 0 ? 'unpaid' : (bccomp($extra['outstanding'], '0', 2) > 0 ? 'partial' : 'paid'))
<p class="mt-2 text-sm text-slate-600">{{ __('resources.milk-sales.fields.payment_status') }}: <strong>{{ __('dairy.state.'.$state) }}</strong></p>

@if ($extra['transitions'] !== [])
    @can('transition', $record)
        <section class="mt-6 card p-4" aria-labelledby="transition-title">
            <h2 id="transition-title" class="section-title">{{ __('dairy.sale.change_status') }}</h2>
            <form method="POST" action="{{ route('milk-sales.transition', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
                @csrf
                <div>
                    <label for="to" class="label">{{ __('resources.milk-sales.fields.status') }}</label>
                    <select id="to" name="to" class="input">
                        @foreach ($extra['transitions'] as $to)<option value="{{ $to }}">{{ __('enums.MilkSaleStatus.'.$to) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="reason" class="label">{{ __('dairy.sale.reason') }}</label>
                    <input id="reason" name="reason" type="text" maxlength="500" class="input">
                    @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-secondary">{{ __('crud.actions.save') }}</button>
            </form>
        </section>
    @endcan
@endif

<section class="mt-6" aria-labelledby="payments-title">
    <h2 id="payments-title" class="section-title">{{ __('dairy.sale.payments') }}</h2>
    <div class="mt-2 overflow-x-auto card">
        @if ($extra['payments'] === [])
            <p class="p-4 text-sm text-slate-500">{{ __('dairy.sale.no_payments') }}</p>
        @else
            <table class="table">
                <thead><tr>
                    <th scope="col">{{ __('dairy.sale.paid_at') }}</th><th scope="col">{{ __('dairy.sale.amount') }}</th>
                    <th scope="col">{{ __('dairy.sale.method') }}</th><th scope="col">{{ __('dairy.sale.reference') }}</th>
                </tr></thead>
                <tbody>
                    @foreach ($extra['payments'] as $p)
                        <tr><td>{{ ($p['paid_at'] ?? $p['date'] ?? null) ? \Carbon\Carbon::parse($p['paid_at'] ?? $p['date'])->format('Y-m-d H:i') : '—' }}</td><td>{{ number_format((float) ($p['amount'] ?? 0), 2) }}</td>
                            <td>{{ isset($p['method']) ? __('dairy.methods.'.$p['method']) : '—' }}</td><td>{{ $p['reference'] ?? $p['notes'] ?? '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @can('pay', $record)
        @if ($record->status === \App\Enums\MilkSaleStatus::Accepted && $outstandingPositive)
            <form method="POST" action="{{ route('milk-sales.pay', $record) }}" class="mt-3 grid gap-3 card p-4 sm:grid-cols-4 sm:items-end">
                @csrf
                <div>
                    <label for="amount" class="label">{{ __('dairy.sale.amount') }}</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $extra['outstanding'] }}" required value="{{ old('amount') }}" class="input">
                    @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="method" class="label">{{ __('dairy.sale.method') }}</label>
                    <select id="method" name="method" class="input">
                        @foreach ($extra['methods'] as $m)<option value="{{ $m }}">{{ __('dairy.methods.'.$m) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="reference" class="label">{{ __('dairy.sale.reference') }}</label>
                    <input id="reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}" class="input">
                    @error('reference')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-primary">{{ __('dairy.sale.record_payment') }}</button>
            </form>
        @endif
    @endcan
</section>
