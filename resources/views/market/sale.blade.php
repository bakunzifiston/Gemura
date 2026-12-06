<section class="mt-6 grid gap-4 sm:grid-cols-3">
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.inventory-sales.fields.total_amount') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->total_amount, 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('resources.inventory-sales.fields.amount_paid') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $record->amount_paid, 2) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('market.outstanding') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['outstanding'], 2) }}</p></div>
</section>
@error('amount')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror
@can('pay', $record)
    @if (bccomp($extra['outstanding'], '0', 2) > 0)
        <form method="POST" action="{{ route('inventory-sales.pay', $record) }}" class="mt-4 flex flex-wrap items-end gap-3 card p-4">@csrf
            <div><label for="amount" class="label">{{ __('market.payment_amount') }}</label><input id="amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $extra['outstanding'] }}" required class="input"></div>
            <button class="btn btn-primary">{{ __('market.record_payment') }}</button>
        </form>
    @endif
@endcan
