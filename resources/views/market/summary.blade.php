@extends('layouts.app')
@section('title', __('nav.inventory_summary'))
@section('content')
    <h1 class="page-title">{{ __('nav.inventory_summary') }}</h1>
    <section class="mt-4 grid gap-4 sm:grid-cols-4">
        <div class="card p-4"><p class="text-sm text-slate-500">{{ __('market.summary.products') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((int) $totals->products) }}</p></div>
        <div class="card p-4"><p class="text-sm text-slate-500">{{ __('market.summary.units') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((int) $totals->units) }}</p></div>
        <div class="card p-4"><p class="text-sm text-slate-500">{{ __('market.summary.value') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $totals->value, 2) }}</p><p class="text-xs text-slate-500">{{ __('market.summary.value_note') }}</p></div>
        <div class="card p-4"><p class="text-sm text-slate-500">{{ __('market.summary.receivables') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format((float) $receivables, 2) }}</p></div>
    </section>
    <section class="mt-6" aria-labelledby="low"><h2 id="low" class="section-title">{{ __('market.summary.low') }}</h2>
        <div class="mt-2 card">
            @if ($low->isEmpty())<p class="p-4 text-sm text-slate-500">{{ __('market.summary.none_low') }}</p>@else
                <ul class="divide-y divide-slate-100 text-sm">@foreach ($low as $p)<li class="flex justify-between px-4 py-2"><a href="{{ route('products.show', $p->id) }}" class="text-brand-700 hover:underline">{{ $p->name }}</a><span>{{ $p->stock_quantity }} / {{ $p->min_stock_level }}</span></li>@endforeach</ul>
            @endif
        </div>
    </section>
@endsection
