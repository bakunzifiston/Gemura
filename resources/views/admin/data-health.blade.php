@extends('layouts.app')
@section('title', __('nav.data_health'))
@section('content')
    <x-ui.page-header :title="__('nav.data_health')" :description="__('admin.health.subtitle')" />
    @php($m = $health['accountsWithoutManager'])
    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="{{ __('nav.data_health') }}">
        <x-ui.kpi :label="__('admin.health.no_manager_mcc')" :value="number_format($m['mcc']->count())" icon="factory" />
        <x-ui.kpi :label="__('admin.health.multi_member')" :value="number_format($m['multiMember']->count())" icon="users" />
        <x-ui.kpi :label="__('admin.health.data_no_members')" :value="number_format($health['dataWithoutMembers']->count())" icon="inbox" />
        <x-ui.kpi :label="__('admin.health.individual')" :value="number_format($m['individual'])" icon="user" />
        <x-ui.kpi :label="__('admin.health.users_no_account')" :value="number_format($health['usersWithoutAccount']['total'])" icon="users" />
        <x-ui.kpi :label="__('admin.health.no_role')" :value="number_format($health['membershipsWithoutRole'])" icon="lock" />
        <x-ui.kpi :label="__('admin.health.payroll_blocked')" :value="number_format($health['payrollBlocked']->count())" icon="wallet" />
        <x-ui.kpi :label="__('admin.health.payroll_single')" :value="number_format($health['payrollSingleApprover']->count())" icon="wallet" />
        <x-ui.kpi :label="__('admin.health.shared_phones')" :value="number_format($health['sharedPhones'])" icon="alert" />
    </section>
    <p class="mt-3 text-sm text-slate-600">{{ __('admin.health.individual_note') }} {{ __('admin.health.note') }} <a class="link" href="{{ route('platform.role-requests.index') }}">{{ __('nav.role_requests') }}</a></p>

    <section class="card mt-6 overflow-hidden"><h2 class="border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800">{{ __('admin.health.no_manager_mcc') }}</h2>
        @if ($m['mcc']->isEmpty())<x-ui.empty icon="check" :title="__('admin.health.none')" class="py-8" />
        @else<div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col" class="text-right">{{ __('admin.members') }}</th><th scope="col">{{ __('admin.role') }}</th><th scope="col">{{ __('admin.onboarding') }}</th><th scope="col" class="text-right">{{ __('admin.health.open_requests') }}</th></tr></thead><tbody>
            @foreach ($m['mcc'] as $a)<tr><td><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td class="font-mono text-xs text-slate-500">{{ $a->code }}</td><td class="text-right tabular-nums">{{ $a->members }}</td><td>{{ $a->roles }}</td><td>{{ $a->onboarded ? __('enums.MccOnboardingReviewStatus.approved') : '—' }}</td><td class="text-right tabular-nums">{{ $a->open_requests ?: '—' }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>


    <section class="card mt-6 overflow-hidden"><h2 class="border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800">{{ __('admin.health.multi_member') }}</h2>
        @if ($m['multiMember']->isEmpty())<x-ui.empty icon="check" :title="__('admin.health.none')" class="py-8" />
        @else<div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col" class="text-right">{{ __('admin.members') }}</th></tr></thead><tbody>
            @foreach ($m['multiMember'] as $a)<tr><td><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td class="font-mono text-xs text-slate-500">{{ $a->code }}</td><td class="text-right tabular-nums">{{ $a->members }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>

    <section class="card mt-6 overflow-hidden"><h2 class="border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800">{{ __('admin.health.data_no_members') }}</h2>
        @if ($health['dataWithoutMembers']->isEmpty())<x-ui.empty icon="check" :title="__('admin.health.none')" class="py-8" />
        @else<div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th></tr></thead><tbody>
            @foreach ($health['dataWithoutMembers'] as $a)<tr><td><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td class="font-mono text-xs text-slate-500">{{ $a->code }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>

    <section class="card mt-6 overflow-hidden"><h2 class="border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800">{{ __('admin.health.payroll_blocked') }}</h2>
        <p class="px-5 pt-3 text-sm text-slate-600">{{ __('admin.health.payroll_note') }}</p>
        @if ($health['payrollBlocked']->isEmpty())<x-ui.empty icon="check" :title="__('admin.health.none')" class="py-8" />
        @else<div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col" class="text-right">{{ __('admin.health.runs') }}</th></tr></thead><tbody>
            @foreach ($health['payrollBlocked'] as $a)<tr><td><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td class="font-mono text-xs text-slate-500">{{ $a->code }}</td><td class="text-right tabular-nums">{{ $a->runs }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>

    <section class="card mt-6 overflow-hidden"><h2 class="border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800">{{ __('admin.health.payroll_single') }}</h2>
        <p class="px-5 pt-3 text-sm text-slate-600">{{ __('admin.health.payroll_single_note') }}</p>
        @if ($health['payrollSingleApprover']->isEmpty())<x-ui.empty icon="check" :title="__('admin.health.none')" class="py-8" />
        @else<div class="overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col" class="text-right">{{ __('admin.health.runs') }}</th></tr></thead><tbody>
            @foreach ($health['payrollSingleApprover'] as $a)<tr><td><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td class="font-mono text-xs text-slate-500">{{ $a->code }}</td><td class="text-right tabular-nums">{{ $a->runs }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>

    <section class="card mt-6 p-5 text-sm text-slate-700"><h2 class="text-sm font-semibold text-slate-800">{{ __('admin.health.users_no_account') }}</h2>
        <p class="mt-1">{{ __('admin.health.users_detail', ['active' => number_format($health['usersWithoutAccount']['active']), 'signed' => number_format($health['usersWithoutAccount']['signedIn'])]) }}</p></section>
@endsection
