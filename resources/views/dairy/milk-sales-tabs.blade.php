@php($tabs = ['' => [__('dairy.relationship.tab_all'), $extra['sold'] + $extra['bought']], 'sold' => [__('dairy.sale.tab_sold'), $extra['sold']], 'bought' => [__('dairy.sale.tab_bought'), $extra['bought']]])
<nav class="mb-4 inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 text-sm font-medium shadow-sm" aria-label="{{ __('dairy.sale.tabs_label') }}">
    @foreach ($tabs as $key => [$label, $count])
        @php($on = (string) ($extra['direction'] ?? '') === (string) $key)
        <a href="{{ route($resource->routeName('index'), $key === '' ? [] : ['direction' => $key]) }}" @if ($on) aria-current="page" @endif class="flex items-center gap-2 rounded-lg px-4 py-2 {{ $on ? 'bg-brand-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">
            {{ $label }}<span class="rounded-full px-2 py-0.5 text-xs {{ $on ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
        </a>
    @endforeach
</nav>
@if (($extra['review'] ?? 0) > 0 || ($extra['reviewing'] ?? false))
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route($resource->routeName('index'), ($extra['reviewing'] ?? false) ? [] : ['review' => 1]) }}" @if ($extra['reviewing'] ?? false) aria-current="page" @endif class="badge {{ ($extra['reviewing'] ?? false) ? 'badge-warning' : 'badge-neutral' }}">{{ __('dairy.sale.tab_review') }} · {{ $extra['review'] }}</a>
        @if ($extra['reviewing'] ?? false)<p class="text-sm text-slate-600">{{ __('dairy.sale.review_note') }}</p>@endif
    </div>
@endif
