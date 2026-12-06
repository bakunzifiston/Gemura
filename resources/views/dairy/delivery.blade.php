<section class="mt-6 card p-4" aria-labelledby="credit-title">
    <h2 id="credit-title" class="section-title">{{ __('dairy.credit.title') }}</h2>
    @error('credit')<p role="alert" class="mt-2 alert alert-danger">{{ $message }}</p>@enderror
    @if ($extra['credited'])
        <p class="mt-2 text-sm text-brand-700">{{ __('dairy.credit.done') }}</p>
    @else
        <p class="mt-1 text-sm text-slate-500">{{ __('dairy.credit.hint') }}</p>
        @can('credit', $record)
            <form method="POST" action="{{ route('gate-deliveries.credit', $record) }}" class="mt-3">@csrf
                <button type="submit" class="btn btn-primary">{{ __('dairy.credit.action') }}</button>
            </form>
        @endcan
    @endif
</section>
