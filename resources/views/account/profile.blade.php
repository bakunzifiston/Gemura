@extends('layouts.app')
@section('title', __('profile.title'))
@section('content')
    <x-ui.page-header :title="__('profile.title')" :description="__('profile.hint')" />

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card lg:col-span-3" aria-labelledby="details">
            <div class="card-header"><h2 id="details" class="section-title">{{ __('profile.details') }}</h2></div>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5 p-5" novalidate>
                @csrf @method('PUT')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><label for="first_name" class="label">{{ __('profile.first_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="first_name" name="first_name" type="text" required maxlength="100" value="{{ old('first_name', $user->first_name) }}" @class(['input', 'input-invalid' => $errors->has('first_name')])>@error('first_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="last_name" class="label">{{ __('profile.last_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="last_name" name="last_name" type="text" required maxlength="100" value="{{ old('last_name', $user->last_name) }}" @class(['input', 'input-invalid' => $errors->has('last_name')])>@error('last_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="phone" class="label">{{ __('profile.phone') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="phone" name="phone" type="tel" required maxlength="30" value="{{ old('phone', $user->phone) }}" @class(['input', 'input-invalid' => $errors->has('phone')])>@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="email" class="label">{{ __('profile.email') }}</label>
                        <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" @class(['input', 'input-invalid' => $errors->has('email')])>@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label for="address" class="label">{{ __('profile.address') }}</label>
                        <input id="address" name="address" type="text" maxlength="255" value="{{ old('address', $user->address) }}" class="input"></div>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <label for="current_password_details" class="label">{{ __('profile.current_password') }}</label>
                    <input id="current_password_details" name="current_password" type="password" autocomplete="current-password" maxlength="255" @class(['input max-w-sm', 'input-invalid' => $errors->has('current_password') && ! old('password')])>
                    <p class="hint">{{ __('profile.confirm_identifier_change') }}</p>
                    @if (! old('password'))@error('current_password')<p class="field-error">{{ $message }}</p>@enderror @endif
                </div>
                <button class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('profile.save') }}</button>
            </form>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="card" aria-labelledby="security">
                <div class="card-header"><h2 id="security" class="section-title">{{ __('profile.security') }}</h2></div>
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 p-5" novalidate>
                    @csrf @method('PUT')
                    <div><label for="current_password" class="label">{{ __('profile.current_password') }}</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" maxlength="255" @class(['input', 'input-invalid' => $errors->has('current_password') && old('password')])>@if (old('password'))@error('current_password')<p class="field-error">{{ $message }}</p>@enderror @endif</div>
                    <div><label for="password" class="label">{{ __('profile.new_password') }}</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" maxlength="255" @class(['input', 'input-invalid' => $errors->has('password')])>
                        <p class="hint">{{ __('profile.password_rules') }}</p>@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="password_confirmation" class="label">{{ __('profile.confirm_password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" maxlength="255" class="input"></div>
                    <button class="btn btn-secondary"><x-ui.icon name="check" class="size-4" />{{ __('profile.change_password') }}</button>
                </form>
            </section>

            <section class="card" aria-labelledby="where">
                <div class="card-header"><h2 id="where" class="section-title">{{ __('profile.account') }}</h2></div>
                <dl class="space-y-2 p-5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('profile.name') }}</dt><dd class="font-medium text-slate-900">{{ $user->name }}</dd></div>
                    @if ($account)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('profile.active_account') }}</dt><dd class="font-medium text-slate-900">{{ $account->account }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('profile.role') }}</dt><dd class="font-medium text-slate-900">{{ $account->role }}</dd></div>
                    @endif
                    <p class="pt-2 text-xs text-slate-500">{{ __('profile.account_hint') }}</p>
                </dl>
            </section>
        </div>
    </div>
@endsection
