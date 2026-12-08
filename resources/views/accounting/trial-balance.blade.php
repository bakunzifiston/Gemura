@extends('layouts.app')
@section('title', __('accounting.trial_balance'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">{{ __('accounting.trial_balance') }}</h1>
        @if ($canExport)<a href="{{ route('ledger.export', array_filter(['from' => $from?->format('Y-m-d'), 'to' => $to?->format('Y-m-d')])) }}" class="btn btn-secondary">{{ __('accounting.export_csv') }}</a>@endif
    </div>
    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 card p-3">
        <div><label for="from" class="block text-xs font-medium text-slate-500">{{ __('accounting.from') }}</label><input id="from" name="from" type="date" value="{{ $from?->format('Y-m-d') }}" class="input input-sm w-auto"></div>
        <div><label for="to" class="block text-xs font-medium text-slate-500">{{ __('accounting.to') }}</label><input id="to" name="to" type="date" value="{{ $to?->format('Y-m-d') }}" class="input input-sm w-auto"></div>
        <button class="btn btn-secondary btn-sm">{{ __('crud.actions.filter') }}</button>
    </form>
    @if (($report['unverified']['count'] ?? 0) > 0)<p role="note" class="mt-4 alert alert-warning">{{ __('accounting.ownership_unverified', ['count' => number_format($report['unverified']['count']), 'amount' => number_format((float) $report['unverified']['amount'], 2)]) }}</p>@endif
    <div class="mt-4 overflow-x-auto card">
        @if ($report['rows']->isEmpty())
            <p class="p-6 text-center text-sm text-slate-500">{{ __('crud.empty.title') }}</p>
        @else
            <table class="table">
                <thead><tr>
                    <th scope="col">{{ __('resources.chart-of-accounts.fields.code') }}</th><th scope="col">{{ __('resources.chart-of-accounts.fields.name') }}</th>
                    <th scope="col" class="text-right">{{ __('accounting.debit') }}</th><th scope="col" class="text-right">{{ __('accounting.credit') }}</th></tr></thead>
                <tbody>
                    @foreach ($report['rows'] as $r)
                        <tr><td>{{ $r->code }}</td><td><a class="text-brand-700 hover:underline" href="{{ route('ledger.account', array_filter(['chart' => $r->id, 'from' => $from?->format('Y-m-d'), 'to' => $to?->format('Y-m-d')])) }}">{{ $r->name }}</a></td>
                            <td class="text-right">{{ (float) $r->balance_debit ? number_format((float) $r->balance_debit, 2) : '' }}</td><td class="text-right">{{ (float) $r->balance_credit ? number_format((float) $r->balance_credit, 2) : '' }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="font-semibold"><td colspan="2">{{ __('accounting.totals') }}
                    <span role="status" class="ml-2 text-xs {{ $report['balanced'] ? 'text-brand-700' : 'text-red-600' }}">{{ $report['balanced'] ? __('accounting.balanced') : __('accounting.unbalanced') }}</span></td>
                    <td class="text-right">{{ number_format((float) $report['debits'], 2) }}</td><td class="text-right">{{ number_format((float) $report['credits'], 2) }}</td></tr></tfoot>
            </table>
        @endif
    </div>
@endsection
