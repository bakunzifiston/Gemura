@error('status')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror
<div class="mt-4 flex flex-wrap gap-2">
    @can('fulfil', $record)
        @php($next = ['pending' => 'accept', 'processing' => 'ship', 'shipped' => 'deliver'][$record->status->value] ?? null)
        @if ($next)<form method="POST" action="{{ route('orders.transition', $record) }}">@csrf<input type="hidden" name="to" value="{{ $next }}"><button class="btn btn-primary">{{ __('market.actions.'.$next) }}</button></form>@endif
    @endcan
    @can('cancel', $record)
        @if ($record->status === \App\Enums\OrderStatus::Pending)<form method="POST" action="{{ route('orders.transition', $record) }}">@csrf<input type="hidden" name="to" value="cancel"><button class="btn btn-danger-outline">{{ __('market.actions.cancel') }}</button></form>@endif
    @endcan
</div>
@if ($extra['isSeller'] && $extra['sales']->isNotEmpty())
    <section class="mt-6" aria-labelledby="osales"><h2 id="osales" class="section-title">{{ __('resources.inventory-sales.title') }}</h2>
        <ul class="mt-2 divide-y divide-slate-100 card text-sm">@foreach ($extra['sales'] as $s)<li class="px-4 py-2"><a class="text-brand-700 hover:underline" href="{{ route('inventory-sales.show', $s->id) }}">{{ number_format((float) $s->total_amount, 2) }}</a> · {{ __('enums.InventorySalePaymentStatus.'.$s->payment_status->value) }}</li>@endforeach</ul></section>
@endif
