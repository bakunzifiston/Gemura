@if ($extra['open'])
    @can('end', $record)
        <section class="mt-6 card p-4">
            @foreach (['ended_at', 'user_id'] as $key)@error($key)<p role="alert" class="mb-2 alert alert-danger">{{ $message }}</p>@enderror @endforeach
            <form method="POST" action="{{ route('staff-shifts.end', $record) }}">@csrf
                <button class="btn btn-primary">{{ __('dairy.shift.end') }}</button>
            </form>
        </section>
    @endcan
@endif
