@extends('layouts.auth')
@section('title', __('authorization.select.title'))
@section('content')
    <h1 class="page-title">{{ __('authorization.select.title') }}</h1>
    @forelse ($accounts as $account)
        <form method="POST" action="{{ route('account.switch') }}" class="mt-3">
            @csrf
            <input type="hidden" name="account_id" value="{{ $account->id }}">
            <button type="submit" class="flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-4 py-3 text-left text-sm shadow-sm hover:bg-slate-50 {{ $account->id === $activeId ? 'border-brand-600 bg-brand-50' : '' }}">
                <span>{{ $account->name }}</span>
                @if ($account->id === $activeId)<span class="text-xs text-brand-700">{{ __('authorization.select.current') }}</span>@endif
            </button>
        </form>
    @empty
        <p class="mt-4 text-sm text-slate-500">{{ __('authorization.select.none') }}</p>
    @endforelse
    <form method="POST" action="{{ route('logout') }}" class="mt-6">
        @csrf
        <button type="submit" class="w-full btn btn-secondary">{{ __('auth_ui.home.logout') }}</button>
    </form>
@endsection
