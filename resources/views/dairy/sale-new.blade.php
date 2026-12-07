@extends('layouts.app')
@section('title', __('dairy.sale_new.title'))
@section('content')
    @php($listTitle = __('resources.milk-sales.title'))
    <x-ui.page-header :title="__('dairy.sale_new.title')" :description="__('dairy.sale_new.hint')" :crumbs="[[$listTitle, route('milk-sales.index')], [__('dairy.sale_new.title'), null]]" />

    @if (! $hasAny)
        <div class="card"><x-ui.empty icon="users" :title="__('dairy.sale_new.no_partners')" :body="__('dairy.sale_new.no_partners_hint')"><a href="{{ route('supplier-relationships.index') }}" class="btn btn-primary mt-5">{{ __('resources.supplier-relationships.title') }}</a></x-ui.empty></div>
    @else
        @if ($errors->any())<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ __('crud.fix_errors') }}</span></div>@endif
        <form method="POST" action="{{ route('milk-sales.new.store') }}" class="card" novalidate>
            @csrf
            <div class="space-y-8 p-6">
                <section aria-labelledby="who">
                    <h2 id="who" class="section-title">{{ __('dairy.sale_new.who') }}</h2>
                    <fieldset class="mt-4">
                        <legend class="sr-only">{{ __('dairy.sale_new.direction') }}</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (['sold' => 'truck', 'bought' => 'cart'] as $value => $icon)
                                <a href="{{ route('milk-sales.new', ['direction' => $value]) }}" @if ($direction === $value) aria-current="page" @endif class="flex items-start gap-3 rounded-xl border p-4 {{ $direction === $value ? 'border-brand-600 bg-brand-50' : 'border-slate-200 hover:border-slate-300' }}">
                                    <x-ui.icon :name="$icon" class="mt-0.5 size-5 text-brand-700" />
                                    <span><span class="block text-sm font-semibold text-slate-900">{{ __('dairy.sale_new.'.$value) }}</span><span class="block text-xs text-slate-500">{{ __('dairy.sale_new.'.$value.'_hint') }}</span></span>
                                </a>
                            @endforeach
                        </div>
                    </fieldset>
                    <input type="hidden" name="direction" value="{{ $direction }}">
                    <div class="mt-5 max-w-lg">
                        <label for="other_account_id" class="label">{{ __('dairy.sale_new.other_'.$direction) }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="other_account_id" name="other_account_id" required @class(['input', 'input-invalid' => $errors->has('other_account_id') || $errors->has('supplier_account_id') || $errors->has('customer_account_id')])>
                            <option value="">{{ __('dairy.sale_new.choose') }}</option>
                            @foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(old('other_account_id', $prefill['other_account_id'] ?? null) === $a->id)>{{ $a->name }} — {{ number_format((float) ($prices[$a->id] ?? 0), 2) }} RWF/L</option>@endforeach
                        </select>
                        <p class="hint">{{ __('dairy.sale_new.price_hint') }}</p>
                        @foreach (['other_account_id', 'supplier_account_id', 'customer_account_id'] as $k)@error($k)<p class="field-error">{{ $message }}</p>@enderror @endforeach
                        @if ($accounts->isEmpty())<p class="mt-2 text-sm text-slate-600">{{ __('dairy.sale_new.none_in_direction_'.$direction) }} <a class="link" href="{{ route('supplier-relationships.index') }}">{{ __('resources.supplier-relationships.title') }}</a></p>@endif
                    </div>
                </section>

                <section aria-labelledby="what" class="border-t border-slate-100 pt-6">
                    <h2 id="what" class="section-title">{{ __('dairy.sale_new.details') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        @foreach (['sale_at', 'quantity', 'unit_price'] as $k)<x-crud.field :resource="$resource" :field="$fields[$k]" :record="null" :presenter="$presenter" :prefill="$prefill" />@endforeach
                        <div class="sm:col-span-2"><x-crud.field :resource="$resource" :field="$fields['notes']" :record="null" :presenter="$presenter" :prefill="$prefill" /></div>
                    </div>
                </section>

                <details class="group border-t border-slate-100 pt-6" @if ($errors->hasAny(['milk_production_id', 'animal_id', 'mcc_gate_delivery_id', 'mcc_manifest_line_id']) || ! empty($prefill['mcc_gate_delivery_id'])) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <span><span class="section-title">{{ __('dairy.sale_new.links') }}</span><span class="section-subtitle block">{{ __('dairy.sale_new.links_hint') }}</span></span>
                        <x-ui.icon name="chevron-down" class="size-5 shrink-0 text-slate-400 transition-transform group-open:rotate-180" />
                    </summary>
                    <dl class="mt-4 space-y-1 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                        @if ($direction === 'sold')<p><span class="font-medium text-slate-800">{{ __('resources.milk-sales.fields.milk_production_id') }}</span> — {{ __('dairy.sale_new.explain_production') }}</p>@endif
                        <p><span class="font-medium text-slate-800">{{ __('resources.milk-sales.fields.mcc_gate_delivery_id') }}</span> — {{ __('dairy.sale_new.explain_delivery') }}</p>
                        <p><span class="font-medium text-slate-800">{{ __('resources.milk-sales.fields.mcc_manifest_line_id') }}</span> — {{ __('dairy.sale_new.explain_line') }}</p>
                    </dl>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        @foreach ($direction === 'sold' ? ['milk_production_id', 'mcc_gate_delivery_id', 'mcc_manifest_line_id'] : ['mcc_gate_delivery_id', 'mcc_manifest_line_id'] as $k)<x-crud.field :resource="$resource" :field="$fields[$k]" :record="null" :presenter="$presenter" :prefill="$prefill" />@endforeach
                    </div>
                </details>
            </div>
            <div class="flex justify-end gap-2 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">
                <a href="{{ route('milk-sales.index') }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
                <button type="submit" class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('crud.actions.save') }}</button>
            </div>
        </form>
    @endif
@endsection
