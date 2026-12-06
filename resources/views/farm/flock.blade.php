<section class="mt-6" aria-labelledby="flock-chart">
    <h2 id="flock-chart" class="section-title">{{ __('farm.flock.trend') }}</h2>
    @if ($extra['has_data'])
        <div class="mt-2"><x-ui.chart :config="$extra['chart']" :label="__('farm.flock.trend')" /></div>
    @else
        <p class="mt-2 card p-4 text-sm text-slate-500">{{ __('farm.no_data') }}</p>
    @endif
</section>
