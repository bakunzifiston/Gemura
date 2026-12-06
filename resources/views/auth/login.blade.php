@extends('layouts.auth')
@section('title', __('auth_ui.login.title'))
@section('content')
    <h1 class="page-title">{{ __('auth_ui.login.title') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('auth_ui.login.subtitle') }}</p>
    <form method="POST" action="{{ url('/login') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="login" class="label">{{ __('auth_ui.login.identifier') }}</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                   class="input">
            @error('login')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">{{ __('auth_ui.login.password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="input">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full">{{ __('auth_ui.login.submit') }}</button>
        <a href="{{ route('password.request') }}" class="block text-center text-sm text-brand-700 hover:underline">{{ __('auth_ui.login.forgot') }}</a>
    </form>
@endsection
