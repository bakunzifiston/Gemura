@extends('layouts.auth')
@section('title', __('auth_ui.forgot.title'))
@section('content')
    <h1 class="page-title">{{ __('auth_ui.forgot.title') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('auth_ui.forgot.subtitle') }}</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="label">{{ __('auth_ui.forgot.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   class="input">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full">{{ __('auth_ui.forgot.submit') }}</button>
        <a href="{{ route('login') }}" class="block text-center text-sm text-brand-700 hover:underline">{{ __('auth_ui.forgot.back') }}</a>
    </form>
@endsection
