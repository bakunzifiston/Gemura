@php($tabs = ['' => [__('dairy.relationship.tab_all'), $extra['sold'] + $extra['bought']], 'sold' => [__('dairy.sale.tab_sold'), $extra['sold']], 'bought' => [__(app(\App\Support\AccountProfile::class)->isCollectionCentre(auth()->user()) ? 'dairy.sale.tab_collection' : 'dairy.sale.tab_bought'), $extra['bought']]])
@unless (app(\App\Support\AccountProfile::class)->isCollectionCentre(auth()->user()))
<nav class="mb-4 inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 text-sm font-medium shadow-sm" aria-label="{{ __('dairy.sale.tabs_label') }}">
    @foreach ($tabs as $key => [$label, $count])
        @php($on = (string) ($extra['direction'] ?? '') === (string) $key)
        <a href="{{ route($resource->routeName('index'), $key === '' ? [] : ['direction' => $key]) }}" @if ($on) aria-current="page" @endif class="flex items-center gap-2 rounded-lg px-4 py-2 {{ $on ? 'bg-brand-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">
            {{ $label }}<span class="rounded-full px-2 py-0.5 text-xs {{ $on ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
        </a>
    @endforeach
</nav>
@endunless
@php($keep = array_filter(['direction' => $extra['direction'] ?? null]))
@if (($extra['review'] ?? 0) > 0 || ($extra['legacy'] ?? 0) > 0 || ($extra['reviewing'] ?? false))
    <div class="mb-4 flex flex-wrap items-center gap-3">
        @if (($extra['review'] ?? 0) > 0 || ($extra['reviewing'] ?? null) === '1')
            @php($onAttention = ($extra['reviewing'] ?? null) === '1')
            <a href="{{ route($resource->routeName('index'), $onAttention ? $keep : $keep + ['review' => 1]) }}" @if ($onAttention) aria-current="page" @endif class="badge {{ $onAttention ? 'badge-warning' : 'badge-neutral' }}">{{ __('dairy.sale.tab_review') }} · {{ $extra['review'] }}</a>
        @endif
        @if (($extra['legacy'] ?? 0) > 0 || ($extra['reviewing'] ?? null) === 'legacy')
            @php($onLegacy = ($extra['reviewing'] ?? null) === 'legacy')
            <a href="{{ route($resource->routeName('index'), $onLegacy ? $keep : $keep + ['review' => 'legacy']) }}" @if ($onLegacy) aria-current="page" @endif class="text-xs {{ $onLegacy ? 'font-semibold text-slate-700' : 'text-slate-500 hover:text-slate-700' }} underline-offset-2 hover:underline">{{ __('dairy.sale.tab_legacy') }} · {{ $extra['legacy'] }}</a>
        @endif
        @if (($extra['reviewing'] ?? null) === '1')<p class="text-sm text-slate-600">{{ __('dairy.sale.review_note') }}</p>@endif
        @if (($extra['reviewing'] ?? null) === 'legacy')<p class="text-sm text-slate-600">{{ __('dairy.sale.legacy_note') }}</p>@endif
    </div>
@endif
