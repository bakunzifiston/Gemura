@extends('layouts.app')
@section('title', __('dairy.customer_new.title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.customer_new.title')" :description="__('dairy.customer_new.hint')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.customer_new.title'), null]]" />
    @include('dairy._relationship-tabs', ['tab' => 'customer'])

    @if ($errors->any())<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ __('crud.fix_errors') }}</span></div>@endif

    <form method="POST" action="{{ route('supplier-relationships.new-customer.store') }}" class="card" novalidate>
        @csrf
        <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label for="first_name" class="label">{{ __('dairy.customer_new.first_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required placeholder="{{ __('dairy.customer_new.first_name') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('first_name')]) @if ($errors->has('first_name')) aria-invalid="true" aria-describedby="first_name-error" @endif>
                    
                    @error('first_name')<p id="first_name-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="last_name" class="label">{{ __('dairy.customer_new.last_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required placeholder="{{ __('dairy.customer_new.last_name') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('last_name')]) @if ($errors->has('last_name')) aria-invalid="true" aria-describedby="last_name-error" @endif>
                    
                    @error('last_name')<p id="last_name-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label">{{ __('dairy.customer_new.phone') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required placeholder="250788123456" inputmode="tel" @class(['input', 'input-invalid' => $errors->has('phone')]) @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
                    <p class="hint">{{ __('dairy.customer_new.phone_hint') }}</p>
                    @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">{{ __('dairy.customer_new.email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="email@example.com" @class(['input', 'input-invalid' => $errors->has('email')]) @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                    
                    @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
                </div>
            <div>
                <label for="type" class="label">{{ __('dairy.customer_new.type') }}</label>
                <select id="type" name="type" @class(['input', 'input-invalid' => $errors->has('type')])>
                    <option value="">{{ __('dairy.customer_new.select_type') }}</option>
                    @foreach ($types as $t)<option value="{{ $t }}" @selected(old('type') === $t)>{{ __('dairy.customer_new.types.'.$t) }}</option>@endforeach
                </select>
                <p class="hint">{{ __('dairy.customer_new.type_hint') }}</p>
                @error('type')<p class="field-error">{{ $message }}</p>@enderror
            </div>
                <div>
                    <label for="price_per_liter" class="label">{{ __('dairy.customer_new.price') }}</label>
                    <input id="price_per_liter" name="price_per_liter" type="number" value="{{ old('price_per_liter') }}" placeholder="0" step="0.01" min="0" max="1000000" inputmode="decimal" @class(['input', 'input-invalid' => $errors->has('price_per_liter')]) @if ($errors->has('price_per_liter')) aria-invalid="true" aria-describedby="price_per_liter-error" @endif>
                    <p class="hint">{{ __('dairy.customer_new.price_hint') }}</p>
                    @error('price_per_liter')<p id="price_per_liter-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="national_id" class="label">{{ __('dairy.customer_new.national_id') }}</label>
                    <input id="national_id" name="national_id" type="text" value="{{ old('national_id') }}" placeholder="{{ __('dairy.customer_new.optional') }}" autocomplete="off" @class(['input', 'input-invalid' => $errors->has('national_id')]) @if ($errors->has('national_id')) aria-invalid="true" aria-describedby="national_id-error" @endif>
                    
                    @error('national_id')<p id="national_id-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="address" class="label">{{ __('dairy.customer_new.address') }}</label>
                    <input id="address" name="address" type="text" value="{{ old('address') }}" placeholder="{{ __('dairy.customer_new.optional') }}" @class(['input', 'input-invalid' => $errors->has('address')]) @if ($errors->has('address')) aria-invalid="true" aria-describedby="address-error" @endif>
                    
                    @error('address')<p id="address-error" class="field-error">{{ $message }}</p>@enderror
                </div>
        </div>
        <div class="flex justify-end gap-2 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <a href="{{ route('supplier-relationships.index') }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('dairy.customer_new.submit') }}</button>
        </div>
    </form>
@endsection
