<section class="mt-6 grid gap-4 sm:grid-cols-3" aria-label="{{ __('dairy.manifest.volumes') }}">
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('dairy.manifest.declared') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['declared'], 3) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('dairy.manifest.gate') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['gate'], 3) }}</p></div>
    <div class="card p-4"><p class="text-sm text-slate-500">{{ __('dairy.manifest.variance') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $extra['variance'], 3) }}</p></div>
</section>
<p @class(['mt-3 alert', 'alert-danger' => $extra['hint'] === 'over_gate', 'alert-warning' => in_array($extra['hint'], ['under_gate', 'no_lines'], true), 'alert-success' => $extra['hint'] === 'in_tolerance']) role="status">{{ __('dairy.manifest.'.$extra['hint']) }}</p>

<section class="mt-6 card p-4" aria-labelledby="workflow-title">
    <h2 id="workflow-title" class="section-title">{{ __('dairy.manifest.workflow') }}</h2>
    @foreach (['status', 'reason'] as $key)@error($key)<p role="alert" class="mt-2 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    @php($s = $record->status->value)
    <div class="mt-3 flex flex-wrap items-start gap-3">
        @can('submit', $record)
            @if ($s === 'draft')
                <form method="POST" action="{{ route('manifests.submit', $record) }}">@csrf<button class="btn btn-primary">{{ __('dairy.manifest.submit') }}</button></form>
            @endif
        @endcan
        @can('decide', $record)
            @if ($s === 'submitted')
                <form method="POST" action="{{ route('manifests.accept', $record) }}">@csrf<button class="btn btn-primary">{{ __('dairy.manifest.accept') }}</button></form>
                <form method="POST" action="{{ route('manifests.reject', $record) }}" class="flex items-end gap-2">@csrf
                    <div><label for="reason" class="label">{{ __('dairy.manifest.reject_reason') }}</label>
                        <input id="reason" name="reason" type="text" required maxlength="500" class="input w-auto"></div>
                    <button class="btn btn-danger-outline">{{ __('dairy.manifest.reject') }}</button>
                </form>
            @elseif ($s === 'rejected')
                <form method="POST" action="{{ route('manifests.reopen', $record) }}">@csrf<button class="btn btn-secondary">{{ __('dairy.manifest.reopen') }}</button></form>
            @endif
        @endcan
    </div>
</section>
