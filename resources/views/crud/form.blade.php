@extends('layouts.app')
@php($creating = $record === null)
@section('title', __("resources.{$resource->slug()}.title"))
@section('content')
    @php($listTitle = __("resources.{$resource->slug()}.title"))
    @php($verb = $creating ? __('crud.actions.create') : __('crud.actions.edit'))
    @php($formTitle = $verb.' · '.__("resources.{$resource->slug()}.singular"))
    <x-ui.page-header :title="$formTitle" :crumbs="[[$listTitle, route($resource->routeName('index'))], [$verb, null]]" />

    @if ($errors->any())
        <div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ __('crud.fix_errors') }}</span></div>
    @endif

    <form method="POST" action="{{ $creating ? route($resource->routeName('store')) : route($resource->routeName('update'), $record->getKey()) }}" class="card" novalidate>
        @csrf
        @unless ($creating) @method('PUT') @endunless
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            @foreach ($resource->formFields($record) as $field)
                <x-crud.field :resource="$resource" :field="$field" :record="$record" :presenter="$presenter" :prefill="$prefill" />
            @endforeach
        </div>
        <div class="flex justify-end gap-2 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <a href="{{ $creating ? route($resource->routeName('index')) : route($resource->routeName('show'), $record->getKey()) }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('crud.actions.save') }}</button>
        </div>
    </form>
@endsection
