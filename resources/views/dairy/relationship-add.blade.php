@extends('layouts.app')
@section('title', __('dairy.relationship.add_title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.relationship.add_title')" :description="__('dairy.relationship.add_hint')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.relationship.add_button'), null]]" />

    @include('dairy._relationship-tabs', ['tab' => 'existing'])

    @foreach (['account_id', 'price_per_liter', 'average_supply_quantity', 'direction'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach

    <form method="POST" action="{{ route('supplier-relationships.find') }}" class="card p-6" role="search">
        @csrf
        <fieldset>
            <legend class="label">{{ __('dairy.relationship.direction') }}</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                @foreach (['supplier' => 'truck', 'customer' => 'cart'] as $value => $icon)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="direction" value="{{ $value }}" class="mt-1 size-4 text-brand-700 focus:ring-brand-600" @checked($direction === $value) required>
                        <span><span class="flex items-center gap-2 text-sm font-semibold text-slate-900"><x-ui.icon :name="$icon" class="size-4 text-brand-700" />{{ __('dairy.relationship.direction_'.$value) }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('dairy.relationship.direction_'.$value.'_hint') }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="mt-5">
            <label for="term" class="label">{{ __('dairy.relationship.term') }}</label>
            <div class="mt-1 flex gap-2">
                <div class="relative flex-1"><span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-ui.icon name="search" class="size-5" /></span>
                    <input id="term" name="term" type="text" value="{{ $term }}" required minlength="3" maxlength="100" autocomplete="off" class="input mt-0 pl-10"></div>
                <button class="btn btn-primary">{{ __('dairy.relationship.find') }}</button>
            </div>
            <p class="hint">{{ __('dairy.relationship.term_hint') }}</p>
            @error('term')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </form>

    @if ($results !== null)
        <x-ui.card :title="__('dairy.relationship.results')" :flush="true" class="mt-6">
            @if ($results->isEmpty())
                <x-ui.empty icon="search" :title="__('dairy.relationship.none')" :body="__('dairy.relationship.none_hint')" class="py-10" />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($results as $a)
                        @php($linked = $direction === 'supplier' ? $a->supplies_me : $a->buys_from_me)
                        <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                            <x-ui.cell-icon icon="building">{{ $a->name }} <span class="ml-1 text-xs font-normal text-slate-500">{{ $a->code }}</span></x-ui.cell-icon>
                            @if ($linked)
                                <x-ui.badge tone="success">{{ __('dairy.relationship.already') }}</x-ui.badge>
                            @else
                                <form method="POST" action="{{ route('supplier-relationships.add.store') }}" class="flex flex-wrap items-end gap-3">
                                    @csrf
                                    <input type="hidden" name="account_id" value="{{ $a->id }}"><input type="hidden" name="direction" value="{{ $direction }}">
                                    <div><label for="price-{{ $a->id }}" class="label text-xs text-slate-500">{{ __('resources.supplier-relationships.fields.price_per_liter') }}</label><input id="price-{{ $a->id }}" name="price_per_liter" type="number" step="0.01" min="0" max="1000000" required class="input input-sm w-32"></div>
                                    <div><label for="avg-{{ $a->id }}" class="label text-xs text-slate-500">{{ __('resources.supplier-relationships.fields.average_supply_quantity') }}</label><input id="avg-{{ $a->id }}" name="average_supply_quantity" type="number" step="0.01" min="0" class="input input-sm w-32"></div>
                                    <button class="btn btn-primary btn-sm"><x-ui.icon name="plus" class="size-4" />{{ __('dairy.relationship.add') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif
@endsection
