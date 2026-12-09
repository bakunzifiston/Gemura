@extends('layouts.app')
@section('title', $heading ?? __('dashboard.title'))
@section('content')
    @php
        $profile = $data['profile'];
        $hour = now()->hour;
    @endphp
    <x-ui.page-header :title="$heading ?? __('dashboard.greeting.'.($hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening')), ['name' => $user->first_name])" :description="__('dashboard.subtitle.'.$profile).' · '.now()->translatedFormat('l, j F Y')">
        <x-slot:actions>
            @if ($profile === 'farm')
                @can('create', \App\Models\MilkProduction::class)<a href="{{ route('milk-production.create') }}" class="btn btn-primary"><x-ui.icon name="plus" class="size-4" />{{ __('dashboard.actions.record_milk') }}</a>@endcan
                @can('browse', \App\Models\Order::class)<a href="{{ route('marketplace.index') }}" class="btn btn-secondary"><x-ui.icon name="bag" class="size-4" />{{ __('nav.marketplace') }}</a>@endcan
            @elseif ($profile === 'mcc')
                @can('create', \App\Models\MccGateDelivery::class)<a href="{{ route('gate-deliveries.create') }}" class="btn btn-primary"><x-ui.icon name="plus" class="size-4" />{{ __('dashboard.actions.record_delivery') }}</a>@endcan
                @can('viewAny', \App\Models\PayrollRun::class)<a href="{{ route('payroll-runs.generate') }}" class="btn btn-secondary"><x-ui.icon name="cash" class="size-4" />{{ __('dashboard.actions.run_payroll') }}</a>@endcan
            @elseif ($profile === 'platform')
                @can('platform.audit.view')<a href="{{ route('platform.audit.index') }}" class="btn btn-secondary"><x-ui.icon name="clock" class="size-4" />{{ __('nav.audit') }}</a>@endcan
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($data['kpis'] === [] && $data['charts'] === [])
        <div class="card"><x-ui.empty icon="grid" :title="__('home.no_modules')"><a href="{{ route('account.select') }}" class="btn btn-secondary mt-4">{{ __('crud.choose_account') }}</a></x-ui.empty></div>
    @endif

    @if ($data['alerts'] !== [])
        <section class="mb-6 space-y-2" aria-label="{{ __('dashboard.alerts.title') }}">
            @foreach ($data['alerts'] as $a)
                <a href="{{ $a['href'] }}" class="alert alert-{{ $a['tone'] === 'info' ? 'info' : 'warning' }} items-center hover:shadow-sm"><x-ui.icon :name="$a['tone'] === 'info' ? 'bell' : 'alert'" class="size-5 shrink-0" /><span class="flex-1">{{ $a['text'] }}</span><x-ui.icon name="chevron-right" class="size-4 shrink-0 opacity-60" /></a>
            @endforeach
        </section>
    @endif

    @if ($profile === 'platform' && ! empty($data['month']))
        <form method="GET" action="{{ route('platform.dashboard') }}" class="mb-4 flex flex-wrap items-end gap-3" aria-label="{{ __('dashboard.pkpi.month') }}">
            <div><label for="month" class="label text-xs text-slate-500">{{ __('dashboard.pkpi.month') }}</label><input id="month" name="month" type="month" max="{{ now()->format('Y-m') }}" value="{{ $data['month'] }}" class="input input-sm w-auto"></div>
            <button class="btn btn-secondary btn-sm"><x-ui.icon name="check" class="size-4" />{{ __('dashboard.pkpi.show') }}</button>
        </form>
    @endif

    @if ($data['kpis'] !== [])
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="{{ __('dashboard.kpis') }}">
            @foreach ($data['kpis'] as $k)<x-ui.kpi :label="$k['label']" :value="$k['value']" :icon="$k['icon']" :href="$k['href']" :hint="$k['hint']" :trend="$k['trend'] ?? null" />@endforeach
        </section>
    @endif

    @if ($data['charts'] !== [])
        <section class="mt-6 grid gap-4 lg:grid-cols-2" aria-label="{{ __('dashboard.charts.title') }}">
            @foreach ($data['charts'] as $c)
                <x-ui.card :title="$c['title']" :description="$c['hint']" class="{{ $c['config']['type'] === 'doughnut' ? '' : '' }}">
                    @if ($c['empty'])<x-ui.empty icon="chart" :title="__('dashboard.empty.chart')" class="py-8" />@else<x-ui.chart :config="$c['config']" :label="$c['title']" />@endif
                </x-ui.card>
            @endforeach
        </section>
    @endif

    @if ($data['lists'] !== [])
        <section class="mt-6 grid gap-4 lg:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('dashboard.lists.title') }}">
            @foreach ($data['lists'] as $l)
                <x-ui.card :title="$l['title']" :flush="true">
                    <x-slot:actions>@if ($l['href'])<a href="{{ $l['href'] }}" class="link inline-flex items-center gap-1">{{ __('crud.view_all') }}<x-ui.icon name="chevron-right" class="size-3.5" /></a>@endif</x-slot:actions>
                    @if ($l['rows'] === [])
                        <p class="px-5 py-8 text-center text-sm text-slate-500">{{ $l['empty'] }}</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($l['rows'] as $r)
                                <li>
                                    @if ($r['href'])<a href="{{ $r['href'] }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">@else<div class="flex items-center justify-between gap-3 px-5 py-3">@endif
                                        <span class="min-w-0"><span class="block truncate text-sm font-medium text-slate-900">{{ $r['primary'] }}</span><span class="block truncate text-xs text-slate-500">{{ $r['secondary'] }}</span></span>
                                        <span class="flex shrink-0 flex-col items-end gap-1">@if ($r['meta'])<span class="text-sm font-medium tabular-nums text-slate-700">{{ $r['meta'] }}</span>@endif @if ($r['badge'])<x-ui.badge :tone="$r['badge']['tone']">{{ $r['badge']['text'] }}</x-ui.badge>@endif</span>
                                    @if ($r['href'])</a>@else</div>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endforeach
        </section>
    @endif
@endsection
