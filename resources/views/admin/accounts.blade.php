@extends('layouts.app')
@php($listTitle = ($filters['directory'] ?? null) ? __('nav.directory_'.($filters['directory'] === 'mcc' ? 'mccs' : 'inactive_mccs')) : __('admin.accounts'))
@section('title', $listTitle)
@section('content')
    <x-ui.page-header :title="$listTitle" />
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
        @if ($filters['directory'] ?? null)<input type="hidden" name="directory" value="{{ $filters['directory'] }}">@endif
        <div class="min-w-48 flex-1 sm:flex-none"><label for="q" class="label text-xs text-slate-500">{{ __('crud.search') }}</label><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="input input-sm w-full sm:w-64"></div>
        <div><label for="type" class="label text-xs text-slate-500">{{ __('admin.type') }}</label><select id="type" name="type" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['tenant','branch','admin'] as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div><label for="status" class="label text-xs text-slate-500">{{ __('admin.status') }}</label><select id="status" name="status" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected(($filters['status'] ?? '') === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        @if (array_filter(\Illuminate\Support\Arr::except($filters ?? [], 'directory')))<a href="{{ route('platform.accounts.index', array_filter(['directory' => $filters['directory'] ?? null])) }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($accounts->isEmpty())
            <x-ui.empty icon="building" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col">{{ __('admin.type') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col" class="table-sticky-end text-right">{{ __('crud.actions.actions') }}</th></tr></thead>
                <tbody>
                    @foreach ($accounts as $a)
                        <tr>
                            <td><x-ui.cell-icon icon="building" :text="$a->name"><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>@if (isset($testIds[$a->id])) <x-ui.badge tone="warning">{{ __('admin.demo_record') }}</x-ui.badge>@endif</x-ui.cell-icon></td>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $a->code }}</td>
                            <td><x-ui.badge tone="neutral">{{ $a->type->value }}</x-ui.badge></td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($a->status->value)">{{ __('enums.AccountStatus.'.$a->status->value) }}</x-ui.badge></td>
                            <td class="table-sticky-end whitespace-nowrap text-right"><a href="{{ route('platform.accounts.show', $a->id) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.view') }}"><x-ui.icon name="eye" class="size-4" /><span class="sr-only">{{ __('crud.actions.view') }} {{ $a->name }}</span></a>@if ($editable->has($a->id))<a href="{{ route('platform.onboarding.edit', $editable[$a->id]) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.edit') }}"><x-ui.icon name="pencil" class="size-4" /><span class="sr-only">{{ __('crud.actions.edit') }} {{ $a->name }}</span></a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
