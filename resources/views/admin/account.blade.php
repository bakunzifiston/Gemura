@extends('layouts.app')
@section('title', $account->name)
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a class="hover:underline" href="{{ route('platform.accounts.index') }}">{{ __('admin.accounts') }}</a></nav>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    <header class="card mt-2 border-t-4 border-t-brand-600 flex flex-wrap items-center gap-4 p-5">
        <div class="min-w-0 flex-1">
            <h1 class="page-title flex items-center gap-2 truncate"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon name="building" class="size-5" /></span>{{ $account->name }}</h1>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500"><span class="font-mono">{{ $account->code }}</span><span>{{ $account->type->value }}</span><x-ui.badge :tone="\App\Support\StatusTone::for($account->status->value)">{{ __('enums.AccountStatus.'.$account->status->value) }}</x-ui.badge></p>
        </div>
        @isset($details)<a href="{{ route('platform.onboarding.edit', $submission->id) }}" class="btn btn-primary btn-sm"><x-ui.icon name="pencil" class="size-4" />{{ __('mcc_wizard.edit_info') }}</a>@else @can('platform.accounts.manage')<a href="{{ route('platform.accounts.edit', $account->id) }}" class="btn btn-primary btn-sm"><x-ui.icon name="pencil" class="size-4" />{{ __('crud.actions.edit') }}</a>@endcan @endisset
    </header>
    @isset($analytics)
        <section class="mt-4" aria-label="{{ __('dashboard.mcc.title') }}">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                <h2 class="flex items-center gap-2 text-base font-semibold text-slate-800"><span class="flex size-7 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon name="chart" class="size-4" /></span>{{ __('dashboard.mcc.title') }}</h2>
                <form method="GET" action="{{ route('platform.accounts.show', $account->id) }}" class="flex items-end gap-2" aria-label="{{ __('dashboard.pkpi.month') }}">
                    <div><label for="month" class="label text-xs text-slate-500">{{ __('dashboard.pkpi.month') }}</label><input id="month" name="month" type="month" max="{{ now()->format('Y-m') }}" value="{{ $analytics['month'] }}" class="input input-sm w-auto"></div>
                    <button class="btn btn-secondary btn-sm"><x-ui.icon name="check" class="size-4" />{{ __('dashboard.pkpi.show') }}</button>
                </form>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($analytics['kpis'] as $k)<x-ui.kpi :label="$k['label']" :value="$k['value']" :icon="$k['icon']" :trend="$k['trend']" />@endforeach
            </div>
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                @foreach ($analytics['charts'] as $c)
                    <x-ui.card :title="$c['title']" :description="$c['hint']" class="{{ $c['key'] === 'daily' ? 'lg:col-span-2' : '' }}">
                        @if ($c['empty'])<x-ui.empty icon="chart" :title="__('dashboard.empty.chart')" class="py-8" />@else<x-ui.chart :config="$c['config']" :label="$c['title']" />@endif
                    </x-ui.card>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">{{ __('dashboard.mcc.note') }}</p>
        </section>
    @endisset
    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
        <div class="grid gap-4">
            @isset($details)
                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700"><x-ui.icon name="clipboard" class="size-4 text-brand-700" />{{ __('mcc_wizard.onboarding_info') }} <span class="font-normal font-mono text-slate-500">{{ $submission->submission_code }}</span></h2>
                @include('admin.onboarding-details', ['details' => $details])
            @elseif ($isMcc ?? false)
                <p class="card p-5 text-sm text-slate-500">{{ __('mcc_wizard.no_onboarding') }}</p>
            @endisset
            <section class="card overflow-hidden"><h2 class="flex items-center gap-2.5 border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800"><span class="flex size-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><x-ui.icon name="users" class="size-4" /></span>{{ __('admin.members') }}</h2>
                <div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.role') }}</th><th scope="col">{{ __('admin.status') }}</th></tr></thead><tbody>@foreach ($members as $m)<tr><td><x-ui.cell-icon icon="user">{{ $m->first_name }} {{ $m->last_name }}</x-ui.cell-icon></td><td>{{ $m->email }}</td><td>{{ $m->role }}</td><td>{{ $m->status }}</td></tr>@endforeach</tbody></table></div></section>
        </div>
        @can('platform.accounts.manage')<form method="POST" action="{{ route('platform.accounts.status', $account->id) }}" class="card grid gap-3 p-4 lg:sticky lg:top-4">@csrf
            <div><label for="status" class="label">{{ __('admin.status') }}</label><select id="status" name="status" class="input">@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected($account->status->value === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div>
            <div><label for="reason" class="label">{{ __('market.reason') }}</label><input id="reason" name="reason" required minlength="3" maxlength="255" class="input"></div>
            <button class="btn btn-secondary">{{ __('crud.actions.save') }}</button></form>@endcan
    </div>
@endsection
