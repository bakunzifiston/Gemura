@extends('layouts.app')
@php($listTitle = __('nav.directory_'.($filters['directory'] === 'mcc' ? 'mccs' : 'inactive_mccs')))
@section('title', $listTitle)
@section('content')
    <x-ui.page-header :title="$listTitle" :description="__('admin.mcc_subtitle')">
        <x-slot:actions>@can('platform.onboarding.review')<a href="{{ route('platform.onboarding.create') }}" class="btn btn-primary btn-sm"><x-ui.icon name="plus" class="size-4" />{{ __('admin.onboarding_new') }}</a>@endcan</x-slot:actions>
    </x-ui.page-header>
    <p class="mb-3 flex items-center gap-2 text-sm font-medium text-slate-700"><x-ui.icon name="building" class="size-4 text-brand-700" />{{ __('admin.mcc_found', ['count' => number_format($accounts->total())]) }}</p>
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
        <input type="hidden" name="directory" value="{{ $filters['directory'] }}">
        <div class="min-w-48 flex-1 sm:flex-none"><label for="q" class="label text-xs text-slate-500">{{ __('crud.search') }}</label><input id="q" name="q" type="search" maxlength="100" placeholder="{{ __('admin.search_mcc') }}" value="{{ $filters['q'] ?? '' }}" class="input input-sm w-full sm:w-72"></div>
        <div><label for="per_page" class="label text-xs text-slate-500">{{ __('admin.page_size') }}</label><select id="per_page" name="per_page" class="input input-sm w-auto">@foreach ([10, 25, 50, 100] as $n)<option value="{{ $n }}" @selected((int) ($filters['per_page'] ?? 50) === $n)>{{ $n }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        <a href="{{ route('platform.accounts.index', array_filter(['directory' => $filters['directory'], 'q' => $filters['q'] ?? null, 'export' => 'csv'])) }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" class="size-4" />{{ __('admin.export_csv') }}</a>
        @if (($filters['q'] ?? null) || ($filters['per_page'] ?? null))<a href="{{ route('platform.accounts.index', ['directory' => $filters['directory']]) }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($accounts->isEmpty())
            <x-ui.empty icon="building" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">#</th><th scope="col">{{ __('admin.mcc_account') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col" class="text-right">{{ __('admin.members') }}</th><th scope="col" class="text-right">{{ __('admin.suppliers') }}</th><th scope="col" class="text-right">{{ __('admin.customers') }}</th><th scope="col" class="text-right">{{ __('admin.sales_litres') }}</th><th scope="col" class="text-right">{{ __('admin.collections_litres') }}</th><th scope="col">{{ __('admin.district') }}</th><th scope="col" class="table-sticky-end text-right">{{ __('crud.actions.actions') }}</th></tr></thead>
                <tbody>
                    @foreach ($accounts as $a)
                        @php($x = $stats[$a->id])
                        <tr>
                            <td class="text-slate-400">{{ $accounts->firstItem() + $loop->index }}</td>
                            <td><x-ui.cell-icon icon="building" :text="$a->name"><a class="font-medium hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>@if (isset($testIds[$a->id])) <x-ui.badge tone="warning">{{ __('admin.demo_record') }}</x-ui.badge>@endif<span class="block font-mono text-xs text-slate-500">{{ $a->code }}</span></x-ui.cell-icon></td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($a->status->value)">{{ __('enums.AccountStatus.'.$a->status->value) }}</x-ui.badge></td>
                            <td class="text-right tabular-nums">{{ number_format($x['members']) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($x['suppliers']) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($x['customers']) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($x['sales'], 0) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($x['collections'], 0) }}</td>
                            <td>{{ $x['district'] ?? '—' }}</td>
                            <td class="table-sticky-end whitespace-nowrap text-right"><a href="{{ route('platform.accounts.show', $a->id) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.view') }}"><x-ui.icon name="eye" class="size-4" /><span class="sr-only">{{ __('crud.actions.view') }} {{ $a->name }}</span></a>@if ($editable->has($a->id))<a href="{{ route('platform.onboarding.edit', $editable[$a->id]) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.edit') }}"><x-ui.icon name="pencil" class="size-4" /><span class="sr-only">{{ __('crud.actions.edit') }} {{ $a->name }}</span></a>@else @can('platform.accounts.manage')<a href="{{ route('platform.accounts.edit', $a->id) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.edit') }}"><x-ui.icon name="pencil" class="size-4" /><span class="sr-only">{{ __('crud.actions.edit') }} {{ $a->name }}</span></a>@endcan @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
