@extends('layouts.auth')
@section('title', __('auth_ui.reset.title'))
@section('content')
    <h1 class="page-title">{{ __('auth_ui.reset.title') }}</h1>
    @if (! $valid)
        <p class="mt-4 text-sm text-red-600">{{ __('auth_ui.reset.expired') }}</p>
        <a href="{{ route('password.request') }}" class="mt-4 block text-sm text-brand-700 hover:underline">{{ __('auth_ui.reset.request_new') }}</a>
    @else
        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="password" class="label">{{ __('auth_ui.reset.password') }}</label>
                <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                       class="input">
                <p class="mt-1 text-xs text-slate-500">{{ __('auth_ui.reset.hint') }}</p>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">{{ __('auth_ui.reset.confirm') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="input">
            </div>
            <button type="submit" class="btn btn-primary w-full">{{ __('auth_ui.reset.submit') }}</button>
        </form>
    @endif
@endsection
