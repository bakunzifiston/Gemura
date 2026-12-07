@extends('layouts.app')
@section('title', __('reports.titles.'.$slug))
@section('content')
    <style media="print">aside, header, nav, form, .no-print { display: none !important; } body { background: #fff; }</style>
    <div class="mb-4 hidden print:block"><x-ui.logo class="h-12 w-auto" /></div>
    <nav class="no-print text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('reports.index') }}" class="hover:underline">{{ __('reports.title') }}</a></nav>
    <div class="mt-1 flex flex-wrap items-center justify-between gap-3"><h1 class="page-title">{{ __('reports.titles.'.$slug) }}</h1>
        <div class="no-print flex gap-2">
            @if ($canExport)
                <a class="btn btn-secondary btn-sm" href="{{ route('reports.export', ['report' => $slug, 'format' => 'csv'] + request()->query()) }}">CSV</a>
                <a class="btn btn-secondary btn-sm" href="{{ route('reports.export', ['report' => $slug, 'format' => 'xlsx'] + request()->query()) }}">Excel</a>
            @endif
            <button type="button" x-data @click="window.print()" class="btn btn-secondary btn-sm">{{ __('reports.print') }}</button>
        </div></div>
    <p class="mt-1 text-xs text-slate-500">{{ __('reports.generated') }} {{ now()->format('Y-m-d H:i') }}@if (in_array('from', $def['params']) && ($params['from'] ?? null)) · {{ __('accounting.from') }} {{ $params['from'] }}@endif @if (($params['to'] ?? null)) · {{ in_array('from', $def['params']) ? __('accounting.to') : __('reports.as_of') }} {{ $params['to'] }}@endif</p>
    @if ($def['params'] !== [])
        <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 card p-3">
            @if (in_array('from', $def['params']))<div><label for="from" class="block text-xs font-medium text-slate-500">{{ __('accounting.from') }}</label><input id="from" name="from" type="date" value="{{ $params['from'] ?? '' }}" class="input input-sm w-auto"></div>@endif
            @if (in_array('to', $def['params']))<div><label for="to" class="block text-xs font-medium text-slate-500">{{ in_array('from', $def['params']) ? __('accounting.to') : __('reports.as_of') }}</label><input id="to" name="to" type="date" value="{{ $params['to'] ?? '' }}" class="input input-sm w-auto"></div>@endif
            @if (in_array('accounts', $def['params']))<fieldset><legend class="block text-xs font-medium text-slate-500">{{ __('reports.cash_accounts') }}</legend><div class="mt-1 flex max-w-xl flex-wrap gap-3">@foreach ($assets as $a)<label class="flex items-center gap-1 text-sm"><input type="checkbox" name="accounts[]" value="{{ $a->id }}" @checked(in_array($a->id, $params['accounts'] ?? [], true))> {{ $a->code }} {{ $a->name }}</label>@endforeach</div></fieldset>@endif
            <button class="btn btn-secondary btn-sm">{{ __('crud.actions.filter') }}</button>
        </form>
    @endif
    @error('accounts')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror
    @foreach ($data['notes'] as $n)<p role="note" class="mt-3 alert alert-warning">{{ __('reports.notes.'.$n) }}</p>@endforeach
    <div class="mt-4 overflow-x-auto card">
        @if ($tableRows === [])<p class="p-6 text-center text-sm text-slate-500">{{ __('crud.empty.title') }}</p>@else
        <table class="table"><thead><tr>
            @foreach ($data['columns'] as $c)<th scope="col" class="{{ in_array($c['format'], ['money', 'qty', 'int']) ? 'text-right' : '' }}">{{ __('reports.cols.'.$c['key']) }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($tableRows as $r)<tr class="{{ $r['total'] ? 'bg-slate-50 font-semibold' : '' }}">
                    @foreach ($data['columns'] as $c)@php($v = $r['cells'][$c['key']] ?? '')<td class="{{ in_array($c['format'], ['money', 'qty', 'int']) ? 'text-right' : '' }}">{{ $v === '' ? '' : match ($c['format']) { 'money', 'qty' => number_format((float) $v, 2), 'int' => number_format((int) $v), default => $v } }}</td>@endforeach</tr>@endforeach
            </tbody></table>
        @endif
    </div>
@endsection
