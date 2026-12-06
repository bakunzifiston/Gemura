<section class="mt-6" aria-labelledby="pig-chart">
    <h2 id="pig-chart" class="section-title">{{ __('farm.pig.trend') }}</h2>
    @if ($extra['has_data'])
        <div class="card mt-2 p-4"><x-ui.chart :config="$extra['chart']" :label="__('farm.pig.trend')" /></div>
    @else
        <p class="mt-2 card p-4 text-sm text-slate-500">{{ __('farm.no_data') }}</p>
    @endif
</section>

@can('update', $record)
    <section class="mt-6 card p-4" aria-labelledby="adjust-title">
        <h2 id="adjust-title" class="section-title">{{ __('farm.pig.adjust_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('farm.pig.adjust_hint') }}</p>
        <form method="POST" action="{{ route('pigs.adjust', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[10rem_1fr_auto] sm:items-end">
            @csrf
            <div>
                <label for="new_count" class="label">{{ __('farm.pig.new_count') }}</label>
                <input id="new_count" name="new_count" type="number" min="0" step="1" required value="{{ old('new_count', $record->current_head_count) }}" class="input">
                @error('new_count')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="reason" class="label">{{ __('farm.pig.reason') }}</label>
                <input id="reason" name="reason" type="text" required minlength="5" maxlength="300" value="{{ old('reason') }}" class="input">
                @error('reason')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn-primary">{{ __('farm.pig.adjust_submit') }}</button>
        </form>
    </section>
@endcan
