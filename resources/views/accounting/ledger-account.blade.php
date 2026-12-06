@extends('layouts.app')
@section('title', $chart->code.' · '.$chart->name)
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('ledger.trial-balance') }}" class="hover:underline">{{ __('accounting.trial_balance') }}</a></nav>
    <h1 class="page-title mt-1">{{ $chart->code }} · {{ $chart->name }}</h1>
    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 card p-3">
        <div><label for="from" class="block text-xs font-medium text-slate-500">{{ __('accounting.from') }}</label><input id="from" name="from" type="date" value="{{ $from?->format('Y-m-d') }}" class="input input-sm w-auto"></div>
        <div><label for="to" class="block text-xs font-medium text-slate-500">{{ __('accounting.to') }}</label><input id="to" name="to" type="date" value="{{ $to?->format('Y-m-d') }}" class="input input-sm w-auto"></div>
        <button class="btn btn-secondary btn-sm">{{ __('crud.actions.filter') }}</button>
    </form>
    <p class="mt-3 text-sm text-slate-600">{{ __('accounting.opening') }}: <strong>{{ number_format((float) $activity['opening'], 2) }}</strong> · {{ __('accounting.closing') }}: <strong>{{ number_format((float) $activity['closing'], 2) }}</strong></p>
    <div class="mt-2 overflow-x-auto card">
        @if ($activity['entries']->isEmpty())
            <p class="p-6 text-center text-sm text-slate-500">{{ __('crud.empty.title') }}</p>
        @else
            <table class="table">
                <thead><tr>
                    <th scope="col">{{ __('resources.journal.fields.transaction_date') }}</th><th scope="col">{{ __('resources.journal.fields.reference_number') }}</th>
                    <th scope="col" class="text-right">{{ __('accounting.debit') }}</th><th scope="col" class="text-right">{{ __('accounting.credit') }}</th><th scope="col" class="text-right">{{ __('accounting.balance') }}</th></tr></thead>
                <tbody>
                    @foreach ($activity['entries'] as $e)
                        <tr><td>{{ \Carbon\Carbon::parse($e->transaction_date)->format('Y-m-d') }}</td><td><a class="text-brand-700 hover:underline" href="{{ route('journal.show', $e->transaction_id) }}">{{ $e->reference_number }}</a></td>
                            <td class="text-right">{{ (float) $e->debit_amount ? number_format((float) $e->debit_amount, 2) : '' }}</td><td class="text-right">{{ (float) $e->credit_amount ? number_format((float) $e->credit_amount, 2) : '' }}</td><td class="text-right">{{ number_format((float) $e->running, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
