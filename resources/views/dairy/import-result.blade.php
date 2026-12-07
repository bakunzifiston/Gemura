@extends('layouts.app')
@section('title', __('dairy.import.result_title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.import.result_title')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.import.title'), route('supplier-relationships.import')], [__('dairy.import.result_title'), null]]">
        <x-slot:actions>
            <a href="{{ route('supplier-relationships.import.report', $result['token']) }}" class="btn btn-secondary"><x-ui.icon name="download" class="size-4" />{{ __('dairy.import.report') }}</a>
            <a href="{{ route('supplier-relationships.index') }}" class="btn btn-primary">{{ __('dairy.import.view_list') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="grid gap-4 sm:grid-cols-2">
        <x-ui.kpi :label="__('dairy.import.imported')" :value="(string) $result['imported']" icon="check" />
        <x-ui.kpi :label="__('dairy.import.skipped')" :value="(string) $result['skipped']" icon="alert" />
    </section>

    <x-ui.card :flush="true" class="mt-6">
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th scope="col">{{ __('dairy.import.col_line') }}</th><th scope="col">{{ __('dairy.import.col_person') }}</th><th scope="col">{{ __('dairy.import.col_status') }}</th></tr></thead>
            <tbody>
                @foreach ($result['results'] as $r)
                    <tr><td class="tabular-nums">{{ $r['line'] }}</td><td>{{ $r['name'] }}</td><td>@if ($r['ok'])<x-ui.badge tone="success">{{ __('dairy.import.imported') }}</x-ui.badge>@else<x-ui.badge tone="danger">{{ __('dairy.import.skipped') }}</x-ui.badge> <span class="ml-1 text-xs text-red-700">{{ $r['error'] }}</span>@endif</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </x-ui.card>
@endsection
