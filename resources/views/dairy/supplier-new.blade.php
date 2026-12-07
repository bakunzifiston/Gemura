@extends('layouts.app')
@section('title', __('dairy.supplier_new.title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.supplier_new.title')" :description="__('dairy.supplier_new.hint')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.supplier_new.title'), null]]" />
    @include('dairy._relationship-tabs', ['tab' => 'new'])

    @if ($errors->any())<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ __('crud.fix_errors') }}</span></div>@endif

    <form method="POST" action="{{ route('supplier-relationships.new.store') }}" class="card" novalidate x-data="{ staff: {{ old('mcc_staff_access') ? 'true' : 'false' }} }">
        @csrf
        <div class="space-y-8 p-6">
            <section aria-labelledby="s-person">
                <h2 id="s-person" class="section-title">{{ __('dairy.supplier_new.person') }}</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="first_name" class="label">{{ __('dairy.supplier_new.first_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required placeholder="{{ __('dairy.supplier_new.first_name') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('first_name')]) @if ($errors->has('first_name')) aria-invalid="true" aria-describedby="first_name-error" @endif>
                
                @error('first_name')<p id="first_name-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="last_name" class="label">{{ __('dairy.supplier_new.last_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required placeholder="{{ __('dairy.supplier_new.last_name') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('last_name')]) @if ($errors->has('last_name')) aria-invalid="true" aria-describedby="last_name-error" @endif>
                
                @error('last_name')<p id="last_name-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="label">{{ __('dairy.supplier_new.phone') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required placeholder="250788123456" inputmode="tel" @class(['input', 'input-invalid' => $errors->has('phone')]) @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
                <p class="hint">{{ __('dairy.supplier_new.phone_hint') }}</p>
                @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">{{ __('dairy.supplier_new.email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="email@example.com" @class(['input', 'input-invalid' => $errors->has('email')]) @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                <p class="hint">{{ __('dairy.supplier_new.email_hint') }}</p>
                @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="national_id" class="label">{{ __('dairy.supplier_new.national_id') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="national_id" name="national_id" type="text" value="{{ old('national_id') }}" required placeholder="{{ __('dairy.supplier_new.national_id') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('national_id')]) @if ($errors->has('national_id')) aria-invalid="true" aria-describedby="national_id-error" @endif>
                
                @error('national_id')<p id="national_id-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="address" class="label">{{ __('dairy.supplier_new.address') }}</label>
                <input id="address" name="address" type="text" value="{{ old('address') }}" placeholder="{{ __('dairy.supplier_new.optional') }}" @class(['input', 'input-invalid' => $errors->has('address')]) @if ($errors->has('address')) aria-invalid="true" aria-describedby="address-error" @endif>
                
                @error('address')<p id="address-error" class="field-error">{{ $message }}</p>@enderror
            </div>
                </div>
                <label class="mt-5 flex items-start gap-3 text-sm"><input type="hidden" name="cooperative_member" value="0"><input type="checkbox" name="cooperative_member" value="1" class="checkbox mt-0.5" @checked(old('cooperative_member'))><span><span class="font-medium text-slate-900">{{ __('dairy.supplier_new.cooperative') }}</span><span class="block text-xs text-slate-500">{{ __('dairy.supplier_new.cooperative_hint') }}</span></span></label>
            </section>

            <section aria-labelledby="s-terms" class="border-t border-slate-100 pt-6">
                <h2 id="s-terms" class="section-title">{{ __('dairy.supplier_new.terms') }}</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="price_per_liter" class="label">{{ __('dairy.supplier_new.price') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="price_per_liter" name="price_per_liter" type="number" value="{{ old('price_per_liter') }}" required placeholder="0" step="0.01" min="0" max="1000000" inputmode="decimal" @class(['input', 'input-invalid' => $errors->has('price_per_liter')]) @if ($errors->has('price_per_liter')) aria-invalid="true" aria-describedby="price_per_liter-error" @endif>
                
                @error('price_per_liter')<p id="price_per_liter-error" class="field-error">{{ $message }}</p>@enderror
            </div>
                </div>
            </section>

            <section aria-labelledby="s-bank" class="border-t border-slate-100 pt-6">
                <h2 id="s-bank" class="section-title">{{ __('dairy.supplier_new.bank') }}</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="bank_name" class="label">{{ __('dairy.supplier_new.bank_name') }}</label>
                <input id="bank_name" name="bank_name" type="text" value="{{ old('bank_name') }}" placeholder="{{ __('dairy.supplier_new.bank_name_ph') }}" @class(['input', 'input-invalid' => $errors->has('bank_name')]) @if ($errors->has('bank_name')) aria-invalid="true" aria-describedby="bank_name-error" @endif>
                
                @error('bank_name')<p id="bank_name-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bank_account_number" class="label">{{ __('dairy.supplier_new.bank_account') }}</label>
                <input id="bank_account_number" name="bank_account_number" type="text" value="{{ old('bank_account_number') }}" placeholder="0123456789012" inputmode="numeric" @class(['input', 'input-invalid' => $errors->has('bank_account_number')]) @if ($errors->has('bank_account_number')) aria-invalid="true" aria-describedby="bank_account_number-error" @endif>
                
                @error('bank_account_number')<p id="bank_account_number-error" class="field-error">{{ $message }}</p>@enderror
            </div>
                </div>
            </section>

            @if ($roles->isNotEmpty())
                <section aria-labelledby="s-access" class="border-t border-slate-100 pt-6">
                    <h2 id="s-access" class="section-title">{{ __('dairy.supplier_new.access') }}</h2>
                    <label class="mt-4 flex items-start gap-3 text-sm"><input type="hidden" name="mcc_staff_access" value="0"><input type="checkbox" name="mcc_staff_access" value="1" class="checkbox mt-0.5" x-model="staff" @checked(old('mcc_staff_access'))><span><span class="font-medium text-slate-900">{{ __('dairy.supplier_new.staff') }}</span><span class="block text-xs text-slate-500">{{ __('dairy.supplier_new.staff_hint') }}</span></span></label>
                    <div class="mt-4 max-w-sm" x-show="staff" x-cloak>
                        <label for="mcc_staff_role_id" class="label">{{ __('dairy.supplier_new.staff_role') }}</label>
                        <select id="mcc_staff_role_id" name="mcc_staff_role_id" class="input" x-bind:required="staff"><option value="">—</option>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected(old('mcc_staff_role_id') === $r->id)>{{ $r->name }}</option>@endforeach</select>
                        @error('mcc_staff_role_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </section>
            @endif
        </div>
        <div class="flex justify-end gap-2 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <a href="{{ route('supplier-relationships.index') }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('dairy.supplier_new.submit') }}</button>
        </div>
    </form>
@endsection
