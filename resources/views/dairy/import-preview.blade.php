@extends('layouts.app')
@section('title', __('dairy.import.preview_title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.import.preview_title')" :description="__('dairy.import.preview_hint')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.import.title'), route('supplier-relationships.import')], [__('dairy.import.preview_title'), null]]" />

    <section class="grid gap-4 sm:grid-cols-3">
        <x-ui.kpi :label="__('dairy.import.rows')" :value="(string) count($preview['rows'])" icon="file" />
        <x-ui.kpi :label="__('dairy.import.ready')" :value="(string) $preview['valid']" icon="check" />
        <x-ui.kpi :label="__('dairy.import.errors_count')" :value="(string) $preview['invalid']" icon="alert" />
    </section>

    <x-ui.card :flush="true" class="mt-6">
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th scope="col">{{ __('dairy.import.col_line') }}</th><th scope="col">{{ __('dairy.import.col_person') }}</th><th scope="col">{{ __('dairy.import.fields.phone') }}</th><th scope="col">{{ __('dairy.import.col_status') }}</th></tr></thead>
            <tbody>
                @foreach ($preview['rows'] as $r)
                    <tr><td class="tabular-nums">{{ $r['line'] }}</td><td>{{ $r['name'] !== '' ? $r['name'] : '—' }}</td><td>{{ $r['phone'] }}</td>
                        <td>@if ($r['errors'] === [])<x-ui.badge tone="success">{{ __('dairy.import.ready_badge') }}</x-ui.badge>@else<x-ui.badge tone="danger">{{ __('dairy.import.error_badge') }}</x-ui.badge><ul class="mt-1 list-disc pl-5 text-xs text-red-700">@foreach ($r['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>@endif</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </x-ui.card>

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('supplier-relationships.import') }}" class="btn btn-secondary">{{ __('dairy.import.back') }}</a>
        @if ($preview['valid'] > 0)
            <form method="POST" action="{{ route('supplier-relationships.import.confirm') }}" x-data="{ busy: false }" @submit="busy = true">@csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">
                <button class="btn btn-primary" x-bind:disabled="busy"><x-ui.icon name="check" class="size-4" /><span x-show="! busy">{{ __('dairy.import.confirm', ['count' => $preview['valid']]) }}</span><span x-show="busy" x-cloak>{{ __('dairy.import.importing') }}</span></button>
            </form>
        @else
            <p class="text-sm text-slate-500">{{ __('dairy.import.none_valid') }}</p>
        @endif
    </div>
@endsection
