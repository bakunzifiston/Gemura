@extends('layouts.auth')
@section('title', __('auth_ui.login.title'))
@section('content')
    <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-ui.icon name="user" class="size-6" /></span>
    <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-brand-700">{{ __('auth_ui.login.welcome') }}</p>
    <h1 class="page-title mt-1 text-3xl">{{ __('auth_ui.login.title') }}</h1>
    <p class="page-subtitle">{{ __('auth_ui.login.subtitle') }}</p>

    @error('login')
        <div role="alert" class="alert alert-danger mt-6"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>
    @enderror

    <form method="POST" action="{{ url('/login') }}" class="mt-6 space-y-5" x-data="{ show: false, busy: false }" @submit="busy = true">
        @csrf
        <div>
            <label for="login" class="label">{{ __('auth_ui.login.identifier') }}</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-ui.icon name="user" class="size-5" /></span>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username" @class(['input pl-10', 'input-invalid' => $errors->has('login')])>
            </div>
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="label">{{ __('auth_ui.login.password') }}</label>
                <a href="{{ route('password.request') }}" class="link text-sm">{{ __('auth_ui.login.forgot') }}</a>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-ui.icon name="lock" class="size-5" /></span>
                <input id="password" name="password" required autocomplete="current-password" x-bind:type="show ? 'text' : 'password'" type="password" @class(['input pl-10 pr-11', 'input-invalid' => $errors->has('password')])>
                <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700" @click="show = ! show"
                        x-bind:aria-label="show ? '{{ __('auth_ui.login.hide') }}' : '{{ __('auth_ui.login.show') }}'" aria-label="{{ __('auth_ui.login.show') }}" x-bind:aria-pressed="show.toString()" aria-pressed="false">
                    <span x-show="! show"><x-ui.icon name="eye" class="size-5" /></span><span x-show="show" x-cloak><x-ui.icon name="eye-off" class="size-5" /></span>
                </button>
            </div>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full py-3 text-[15px]" x-bind:disabled="busy">
            <span x-show="! busy">{{ __('auth_ui.login.submit') }}</span><span x-show="busy" x-cloak>{{ __('auth_ui.login.signing_in') }}</span>
        </button>
    </form>

    <p class="mt-8 flex items-start gap-2 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500"><x-ui.icon name="info" class="mt-0.5 size-4 shrink-0 text-slate-400" />{{ __('auth_ui.login.help') }}</p>
@endsection
