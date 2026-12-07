@extends('layouts.app')
@section('title', __('dairy.relationship_edit.title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.relationship_edit.title').' · '.$other->name" :crumbs="[[$listTitle, route('supplier-relationships.index')], [$other->name, route('supplier-relationships.show', $record)], [__('crud.actions.edit'), null]]" />

    @if ($errors->any())<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ __('crud.fix_errors') }}</span></div>@endif

    <form method="POST" action="{{ route('supplier-relationships.details.update', $record) }}" class="card" novalidate>
        @csrf @method('PUT')
        <div class="space-y-8 p-6">
            <section aria-labelledby="e-account">
                <h2 id="e-account" class="section-title">{{ __('dairy.relationship_edit.account') }}</h2>
                <dl class="mt-4 grid gap-5 sm:grid-cols-3">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dairy.relationship_edit.account_name') }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $other->name }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dairy.relationship_edit.code') }}</dt><dd class="mt-1 text-sm text-slate-900">{{ $other->code ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('resources.supplier-relationships.fields.party_role') }}</dt><dd class="mt-1"><x-ui.badge :tone="\App\Support\StatusTone::for($role)">{{ __('choices.party_role.'.$role) }}</x-ui.badge></dd></div>
                </dl>
            </section>

            @if ($person)
                <section aria-labelledby="e-person" class="border-t border-slate-100 pt-6">
                    <h2 id="e-person" class="section-title">{{ __('dairy.relationship_edit.person') }}</h2>
                    <p class="section-subtitle">{{ __('dairy.relationship_edit.person_hint') }}</p>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="first_name" class="label">{{ __('dairy.relationship_edit.first_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $person->first_name) }}" required @class(['input', 'input-invalid' => $errors->has('first_name')]) @if ($errors->has('first_name')) aria-invalid="true" aria-describedby="first_name-error" @endif>
                    @error('first_name')<p id="first_name-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="last_name" class="label">{{ __('dairy.relationship_edit.last_name') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $person->last_name) }}" required @class(['input', 'input-invalid' => $errors->has('last_name')]) @if ($errors->has('last_name')) aria-invalid="true" aria-describedby="last_name-error" @endif>
                    @error('last_name')<p id="last_name-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label">{{ __('dairy.relationship_edit.phone') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $person->phone) }}" required inputmode="tel" @class(['input', 'input-invalid' => $errors->has('phone')]) @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
                    <p class="hint">{{ __('dairy.relationship_edit.phone_hint') }}</p>@error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">{{ __('dairy.relationship_edit.email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $person->email) }}" @class(['input', 'input-invalid' => $errors->has('email')]) @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                    @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="national_id" class="label">{{ __('dairy.relationship_edit.national_id') }}</label>
                    <input id="national_id" name="national_id" type="text" value="{{ old('national_id', $person->nid) }}" @class(['input', 'input-invalid' => $errors->has('national_id')]) @if ($errors->has('national_id')) aria-invalid="true" aria-describedby="national_id-error" @endif>
                    @error('national_id')<p id="national_id-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="address" class="label">{{ __('dairy.relationship_edit.address') }}</label>
                    <input id="address" name="address" type="text" value="{{ old('address', $person->address) }}" @class(['input', 'input-invalid' => $errors->has('address')]) @if ($errors->has('address')) aria-invalid="true" aria-describedby="address-error" @endif>
                    @error('address')<p id="address-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                    </div>
                    @if ($role === 'supplier')
                        <label class="mt-5 flex items-start gap-3 text-sm"><input type="hidden" name="cooperative_member" value="0"><input type="checkbox" name="cooperative_member" value="1" class="checkbox mt-0.5" @checked(old('cooperative_member', $person->supplier_segment === 'cooperative_member'))><span class="font-medium text-slate-900">{{ __('dairy.supplier_new.cooperative') }}</span></label>
                    @else
                        <div class="mt-5 max-w-sm"><label for="type" class="label">{{ __('dairy.customer_new.type') }}</label>
                            <select id="type" name="type" class="input">@foreach ($types as $t)<option value="{{ $t }}" @selected(old('type', $person->account_type->value) === $t)>{{ __('dairy.customer_new.types.'.$t) }}</option>@endforeach</select></div>
                    @endif
                </section>

                @if ($role === 'supplier')
                    <section aria-labelledby="e-bank" class="border-t border-slate-100 pt-6">
                        <h2 id="e-bank" class="section-title">{{ __('dairy.supplier_new.bank') }}</h2>
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="bank_name" class="label">{{ __('dairy.relationship_edit.bank_name') }}</label>
                    <input id="bank_name" name="bank_name" type="text" value="{{ old('bank_name', $other->bank_name) }}" @class(['input', 'input-invalid' => $errors->has('bank_name')]) @if ($errors->has('bank_name')) aria-invalid="true" aria-describedby="bank_name-error" @endif>
                    @error('bank_name')<p id="bank_name-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bank_account_number" class="label">{{ __('dairy.relationship_edit.bank_account') }}</label>
                    <input id="bank_account_number" name="bank_account_number" type="text" value="{{ old('bank_account_number', $other->bank_account_number) }}" inputmode="numeric" @class(['input', 'input-invalid' => $errors->has('bank_account_number')]) @if ($errors->has('bank_account_number')) aria-invalid="true" aria-describedby="bank_account_number-error" @endif>
                    @error('bank_account_number')<p id="bank_account_number-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                        </div>
                    </section>
                @endif
            @else
                <p class="alert alert-info"><x-ui.icon name="info" class="mt-0.5 size-5 shrink-0" /><span>{{ __('dairy.relationship_edit.not_managed') }}</span></p>
            @endif

            <section aria-labelledby="e-terms" class="border-t border-slate-100 pt-6">
                <h2 id="e-terms" class="section-title">{{ __('dairy.supplier_new.terms') }}</h2>
                @unless ($canPrice)<p class="section-subtitle">{{ __('dairy.relationship_edit.price_locked') }}</p>@endunless
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="price_per_liter" class="label">{{ __('dairy.supplier_new.price') }}</label>
                        @if ($canPrice)
                            <input id="price_per_liter" name="price_per_liter" type="number" step="0.01" min="0" max="1000000" required value="{{ old('price_per_liter', $record->price_per_liter) }}" @class(['input', 'input-invalid' => $errors->has('price_per_liter')])>
                        @else
                            <p class="mt-2 text-sm text-slate-900">{{ $record->price_per_liter }}</p>
                        @endif
                        @error('price_per_liter')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="average_supply_quantity" class="label">{{ __('resources.supplier-relationships.fields.average_supply_quantity') }}</label>
                        @if ($canPrice)
                            <input id="average_supply_quantity" name="average_supply_quantity" type="number" step="0.01" min="0" max="1000000" value="{{ old('average_supply_quantity', $record->average_supply_quantity) }}" @class(['input', 'input-invalid' => $errors->has('average_supply_quantity')])>
                        @else
                            <p class="mt-2 text-sm text-slate-900">{{ $record->average_supply_quantity }}</p>
                        @endif
                    </div>
                    <div>
                        <label for="relationship_status" class="label">{{ __('resources.supplier-relationships.fields.relationship_status') }}</label>
                        <select id="relationship_status" name="relationship_status" class="input">@foreach (['active', 'inactive'] as $st)<option value="{{ $st }}" @selected(old('relationship_status', $record->relationship_status->value) === $st)>{{ __('enums.RelationshipStatus.'.$st) }}</option>@endforeach</select>
                    </div>
                </div>
            </section>
        </div>
        <div class="flex justify-end gap-2 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <a href="{{ route('supplier-relationships.show', $record) }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('crud.actions.save') }}</button>
        </div>
    </form>
@endsection
