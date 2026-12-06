@if ($extra['pending'])
    @can('decide', $record)
        <section class="mt-6 card p-4" aria-labelledby="decide-title">
            <h2 id="decide-title" class="section-title">{{ __('dairy.test.decide') }}</h2>
            @foreach (['outcome', 'rejection_cause'] as $key)@error($key)<p role="alert" class="mt-2 alert alert-danger">{{ $message }}</p>@enderror @endforeach
            <form method="POST" action="{{ route('test-results.decide', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">@csrf
                <div><label for="outcome" class="label">{{ __('resources.test-results.fields.outcome') }}</label>
                    <select id="outcome" name="outcome" class="input">
                        <option value="accepted">{{ __('enums.MccMilkTestOutcome.accepted') }}</option><option value="rejected">{{ __('enums.MccMilkTestOutcome.rejected') }}</option>
                    </select></div>
                <div><label for="rejection_cause" class="label">{{ __('resources.test-results.fields.rejection_cause') }}</label>
                    <input id="rejection_cause" name="rejection_cause" type="text" maxlength="500" list="reasons" class="input">
                    <datalist id="reasons">@foreach ($extra['reasons'] as $reason)<option value="{{ $reason }}">@endforeach</datalist></div>
                <button class="btn btn-primary">{{ __('dairy.test.record') }}</button>
            </form>
        </section>
    @endcan
@endif
