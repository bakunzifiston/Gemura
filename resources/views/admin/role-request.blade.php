@extends('layouts.app')
@section('title', __('admin.role_request.title'))
@section('content')
    <x-ui.page-header :title="__('admin.role_request.title')" :description="__('admin.role_request.hint')" />

    @error('role')<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="rq">
            <div class="card-header"><h2 id="rq" class="section-title">{{ __('admin.role_request.ask') }}</h2></div>
            @if ($roles === [])
                <p class="p-5 text-sm text-slate-600">{{ __('admin.role_request.nothing_to_ask') }}</p>
            @else
                <form method="POST" action="{{ route('account.role-request.store') }}" class="space-y-5 p-5">
                    @csrf
                    <div>
                        <label for="role" class="label">{{ __('admin.role_request.role') }}</label>
                        <select id="role" name="role" class="input" required>
                            @foreach ($roles as $r)<option value="{{ $r->slug }}">{{ $r->name }}</option>@endforeach
                        </select>
                        <p class="hint">{{ $roles[0]->description }}</p>
                    </div>
                    <div>
                        <label for="note" class="label">{{ __('admin.role_request.note') }}</label>
                        <textarea id="note" name="note" rows="3" maxlength="{{ config('role_requests.note_max_length') }}" class="input">{{ old('note') }}</textarea>
                    </div>
                    <button class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('admin.role_request.send') }}</button>
                </form>
            @endif
        </section>
        <section class="card" aria-labelledby="rh">
            <div class="card-header"><h2 id="rh" class="section-title">{{ __('admin.role_request.history') }}</h2></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($history as $h)
                    <li class="flex items-center justify-between gap-3 px-5 py-3"><span>{{ $h->role }} · {{ \Illuminate\Support\Carbon::parse($h->created_at)->format('Y-m-d') }}</span>
                        <x-ui.badge :tone="$h->outcome === 'role_request.approved' ? 'success' : ($h->outcome === 'open' ? 'warning' : 'danger')">{{ __('admin.role_request.outcome.'.str_replace('role_request.', '', $h->outcome)) }}</x-ui.badge></li>
                @empty
                    <li class="px-5 py-4 text-slate-500">{{ __('admin.role_request.none_yet') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
