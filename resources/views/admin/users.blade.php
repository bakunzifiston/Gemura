@extends('layouts.app')
@section('title', __('admin.users'))
@section('content')
    <x-ui.page-header :title="__('admin.users')" />
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes','membership','kyc','kyc_status'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
        <div class="min-w-48 flex-1 sm:flex-none"><label for="q" class="label text-xs text-slate-500">{{ __('crud.search') }}</label><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="input input-sm w-full sm:w-64"></div>
        <div><label for="status" class="label text-xs text-slate-500">{{ __('admin.status') }}</label><select id="status" name="status" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected(($filters['status'] ?? '') === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div>
        <div><label for="membership" class="label text-xs text-slate-500">{{ __('admin.memberships_filter') }}</label><select id="membership" name="membership" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['none','no_role','multiple'] as $m)<option value="{{ $m }}" @selected(($filters['membership'] ?? '') === $m)>{{ __('admin.membership_filter.'.$m) }}</option>@endforeach</select></div>
        <div><label for="kyc" class="label text-xs text-slate-500">{{ __('admin.kyc') }}</label><select id="kyc" name="kyc" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['pending','verified','rejected'] as $k)<option value="{{ $k }}" @selected(($filters['kyc'] ?? '') === $k)>{{ $k }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        @if (array_filter($filters ?? []))<a href="{{ route('platform.users.index') }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($users->isEmpty())
            <x-ui.empty icon="users" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.accounts_and_roles') }}</th><th scope="col">{{ __('admin.mcc') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col">{{ __('admin.last_login') }}</th><th scope="col" class="table-sticky-end text-right"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead>
                @foreach ($users as $u)
                    @php($mine = $memberships->get($u->id, collect()))
                    @php($canManage = auth()->user()->can('platform.users.manage') && $u->id !== auth()->id())
                    <tbody x-data="{ open: false }" class="border-b border-slate-100 last:border-0">
                        <tr class="!border-0">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold uppercase text-brand-700" aria-hidden="true">{{ mb_substr($u->first_name, 0, 1) }}{{ mb_substr($u->last_name, 0, 1) }}</span>
                                    <div class="min-w-0">
                                        <p class="max-w-56 truncate font-medium text-slate-900" title="{{ $u->first_name }} {{ $u->last_name }}">{{ $u->first_name }} {{ $u->last_name }}</p>
                                        <p class="max-w-56 truncate text-xs text-slate-500" title="{{ $u->email }}">{{ $u->email ?: '—' }}@if ($u->phone) <span aria-hidden="true">·</span> <span class="tabular-nums">{{ $u->phone }}</span>@endif</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($mine->isEmpty())
                                    <x-ui.badge tone="warning"><x-ui.icon name="alert" class="size-3.5" />{{ __('admin.no_account') }}</x-ui.badge>
                                @else
                                    <ul class="flex max-w-96 flex-wrap items-center gap-1.5">
                                        @foreach ($mine->take(2) as $m)
                                            <li class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs {{ $m->status === 'inactive' ? 'opacity-60' : '' }}">
                                                <x-ui.icon :name="$m->account_type === 'admin' ? 'shield' : 'building'" class="size-3.5 shrink-0 text-brand-700" />
                                                @can('platform.accounts.view')<a href="{{ route('platform.accounts.show', $m->account_id) }}" class="max-w-32 truncate font-medium text-slate-900 hover:underline" title="{{ $m->account_name }}">{{ $m->account_name }}</a>@else<span class="max-w-32 truncate font-medium text-slate-900" title="{{ $m->account_name }}">{{ $m->account_name }}</span>@endcan
                                                @if ($m->role_name)<x-ui.badge tone="brand">{{ $m->role_name }}</x-ui.badge>@else<x-ui.badge tone="danger">{{ __('admin.no_role') }}</x-ui.badge>@endif
                                            </li>
                                        @endforeach
                                        @if ($mine->count() > 2)<li><x-ui.badge tone="neutral" title="{{ $mine->skip(2)->pluck('account_name')->implode(', ') }}">+{{ $mine->count() - 2 }}</x-ui.badge></li>@endif
                                    </ul>
                                @endif
                            </td>
                            @php($myMccs = $mccs->get($u->id, collect()))
                            <td>
                                @if ($myMccs->isEmpty())<span class="text-slate-400">—</span>@else
                                    <ul class="flex max-w-60 flex-wrap items-center gap-1.5">
                                        @foreach ($myMccs->take(2) as $mccId => $mccName)
                                            <li class="inline-flex max-w-full items-center gap-1.5 text-xs font-medium text-slate-800"><x-ui.icon name="factory" class="size-3.5 shrink-0 text-brand-700" />@can('platform.accounts.view')<a href="{{ route('platform.accounts.show', $mccId) }}" class="max-w-40 truncate hover:underline" title="{{ $mccName }}">{{ $mccName }}</a>@else<span class="max-w-40 truncate" title="{{ $mccName }}">{{ $mccName }}</span>@endcan</li>
                                        @endforeach
                                        @if ($myMccs->count() > 2)<li><x-ui.badge tone="neutral" title="{{ $myMccs->skip(2)->implode(', ') }}">+{{ $myMccs->count() - 2 }}</x-ui.badge></li>@endif
                                    </ul>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-col items-start gap-1">
                                    <x-ui.badge :tone="\App\Support\StatusTone::for($u->status->value)">{{ __('enums.AccountStatus.'.$u->status->value) }}</x-ui.badge>
                                    <a href="{{ route('platform.users.index', array_filter(array_merge($filters ?? [], ['kyc' => $u->kyc_status->value]))) }}" class="text-xs text-slate-500 underline decoration-dotted underline-offset-2 hover:text-brand-700" title="{{ __('admin.kyc_filter_hint', ['status' => $u->kyc_status->value]) }}">{{ __('admin.kyc') }}: {{ $u->kyc_status->value }}</a>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-slate-600">{{ $u->last_login?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="table-sticky-end text-right">
                                @if ($canManage)<button type="button" class="btn btn-secondary btn-sm whitespace-nowrap" @click="open = ! open" x-bind:aria-expanded="open"><x-ui.icon name="pencil" class="size-4" />{{ __('admin.manage') }}</button>@endif
                            </td>
                        </tr>
                        @if ($canManage)
                            <tr x-show="open" x-cloak class="!border-0 bg-slate-50/70">
                                <td colspan="6" class="!py-4">
                                    <div class="space-y-4">
                                        <form method="POST" action="{{ route('platform.users.kyc', $u->id) }}" class="flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3">@csrf
                                            <div class="min-w-44 flex-1"><p class="text-sm font-medium text-slate-900">{{ __('admin.kyc_review') }}</p><p class="text-xs text-slate-500">{{ __('admin.kyc') }}: {{ $u->kyc_status->value }}@if ($u->kyc_status->value === 'rejected' && $u->kyc_rejection_reason) · {{ $u->kyc_rejection_reason }}@endif</p></div>
                                            <div><label class="label text-xs text-slate-500" for="ks-{{ $u->id }}">{{ __('admin.status') }}</label><select id="ks-{{ $u->id }}" name="kyc_status" required class="input input-sm mt-0 w-36">@foreach (['verified','rejected','pending'] as $k)<option value="{{ $k }}" @selected($u->kyc_status->value === $k)>{{ $k }}</option>@endforeach</select></div>
                                            <div><label class="label text-xs text-slate-500" for="kr-{{ $u->id }}">{{ __('market.reason') }}</label><input id="kr-{{ $u->id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-44"></div>
                                            <button class="btn btn-secondary btn-sm whitespace-nowrap">{{ __('admin.kyc_save') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('platform.users.status', $u->id) }}" class="flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3">@csrf<input type="hidden" name="status" value="{{ $u->status->value === 'active' ? 'inactive' : 'active' }}">
                                            <div class="min-w-44 flex-1"><p class="text-sm font-medium text-slate-900">{{ __('admin.user_access') }}</p><p class="text-xs text-slate-500">{{ __('enums.AccountStatus.'.$u->status->value) }}</p></div>
                                            <div><label class="label text-xs text-slate-500" for="r-{{ $u->id }}">{{ __('market.reason') }}</label><input id="r-{{ $u->id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-44"></div>
                                            <button class="btn btn-ghost btn-sm whitespace-nowrap">{{ $u->status->value === 'active' ? __('admin.deactivate') : __('admin.reactivate') }}</button>
                                        </form>
                                        <div class="space-y-3">
                                            @foreach ($mine as $m)
                                                <div class="flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-3">
                                                    <div class="min-w-44 flex-1"><p class="text-sm font-medium text-slate-900">{{ $m->account_name }}</p><p class="text-xs text-slate-500">{{ $m->role_name ?? __('admin.no_role') }}</p></div>
                                                    @if ($m->account_type === 'admin')
                                                        <x-ui.badge tone="neutral">{{ __('admin.platform_account_locked') }}</x-ui.badge>
                                                    @elseif ($m->link_id === null)
                                                        <form method="POST" action="{{ route('platform.users.memberships.add', $u->id) }}" class="flex flex-wrap items-end gap-2">@csrf<input type="hidden" name="account" value="{{ $m->account_id }}">
                                                            <div><label class="label text-xs text-slate-500" for="cr-{{ $u->id }}-{{ $m->account_id }}">{{ __('admin.role') }}</label><select id="cr-{{ $u->id }}-{{ $m->account_id }}" name="platform_role_id" required class="input input-sm mt-0 w-44">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                                                            <div><label class="label text-xs text-slate-500" for="cn-{{ $u->id }}-{{ $m->account_id }}">{{ __('market.reason') }}</label><input id="cn-{{ $u->id }}-{{ $m->account_id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-44"></div>
                                                            <button class="btn btn-primary btn-sm">{{ __('admin.give_role') }}</button>
                                                        </form>
                                                    @else
                                                        <form method="POST" action="{{ route('platform.memberships.role', $m->link_id) }}" class="flex flex-wrap items-end gap-2">@csrf
                                                            <div><label class="label text-xs text-slate-500" for="rl-{{ $m->link_id }}">{{ __('admin.role') }}</label><select id="rl-{{ $m->link_id }}" name="platform_role_id" required class="input input-sm mt-0 w-44">@foreach ($roles as $r)<option value="{{ $r->id }}" @selected($r->id === $m->role_id)>{{ $r->name }}</option>@endforeach</select></div>
                                                            <div><label class="label text-xs text-slate-500" for="rr-{{ $m->link_id }}">{{ __('market.reason') }}</label><input id="rr-{{ $m->link_id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-44"></div>
                                                            <button class="btn btn-secondary btn-sm">{{ __('admin.change_role') }}</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('platform.memberships.status', $m->link_id) }}" class="flex flex-wrap items-end gap-2">@csrf<input type="hidden" name="active" value="{{ $m->status === 'inactive' ? 1 : 0 }}">
                                                            <div><label class="label text-xs text-slate-500" for="rs-{{ $m->link_id }}">{{ __('market.reason') }}</label><input id="rs-{{ $m->link_id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-36"></div>
                                                            <button class="btn btn-ghost btn-sm whitespace-nowrap">{{ $m->status === 'inactive' ? __('admin.reactivate') : __('admin.deactivate') }}</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endforeach
                                            <form method="POST" action="{{ route('platform.users.memberships.add', $u->id) }}" class="flex flex-wrap items-end gap-2 rounded-lg border border-dashed border-brand-200 bg-brand-50/40 p-3">@csrf
                                                <div><label class="label text-xs text-slate-500" for="aa-{{ $u->id }}">{{ __('admin.account_name_or_code') }}</label><input id="aa-{{ $u->id }}" name="account" required maxlength="150" class="input input-sm mt-0 w-56"></div>
                                                <div><label class="label text-xs text-slate-500" for="ar-{{ $u->id }}">{{ __('admin.role') }}</label><select id="ar-{{ $u->id }}" name="platform_role_id" required class="input input-sm mt-0 w-44">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                                                <div><label class="label text-xs text-slate-500" for="an-{{ $u->id }}">{{ __('market.reason') }}</label><input id="an-{{ $u->id }}" name="reason" required minlength="3" maxlength="255" class="input input-sm mt-0 w-44"></div>
                                                <button class="btn btn-primary btn-sm"><x-ui.icon name="plus" class="size-4" />{{ __('admin.add_to_account') }}</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                @endforeach
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
