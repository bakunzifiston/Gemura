@extends('layouts.app')
@section('title', __('admin.users'))
@section('content')
    <x-ui.page-header :title="__('admin.users')" />
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
        <div class="min-w-48 flex-1 sm:flex-none"><label for="q" class="label text-xs text-slate-500">{{ __('crud.search') }}</label><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="input input-sm w-full sm:w-64"></div>
        <div><label for="status" class="label text-xs text-slate-500">{{ __('admin.status') }}</label><select id="status" name="status" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected(($filters['status'] ?? '') === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        @if (array_filter($filters ?? []))<a href="{{ route('platform.users.index') }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($users->isEmpty())
            <x-ui.empty icon="users" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.phone') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col">{{ __('admin.kyc') }}</th><th scope="col">{{ __('admin.last_login') }}</th><th scope="col" class="table-sticky-end text-right"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td><x-ui.cell-icon icon="user" :text="$u->first_name.' '.$u->last_name">{{ $u->first_name }} {{ $u->last_name }}</x-ui.cell-icon></td>
                            <td><span class="block max-w-52 truncate" title="{{ $u->email }}">{{ $u->email ?: '—' }}</span></td>
                            <td class="whitespace-nowrap tabular-nums">{{ $u->phone ?: '—' }}</td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($u->status->value)">{{ __('enums.AccountStatus.'.$u->status->value) }}</x-ui.badge></td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($u->kyc_status->value)">{{ $u->kyc_status->value }}</x-ui.badge></td>
                            <td class="whitespace-nowrap text-slate-600">{{ $u->last_login?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="table-sticky-end">@can('platform.users.manage')@if ($u->id !== auth()->id())<form method="POST" action="{{ route('platform.users.status', $u->id) }}" class="flex items-center justify-end gap-2">@csrf<input type="hidden" name="status" value="{{ $u->status->value === 'active' ? 'inactive' : 'active' }}"><label class="sr-only" for="r-{{ $u->id }}">{{ __('market.reason') }}</label><input id="r-{{ $u->id }}" name="reason" required minlength="3" maxlength="255" placeholder="{{ __('market.reason') }}" class="input input-sm mt-0 w-36"><button class="btn btn-secondary btn-sm whitespace-nowrap">{{ $u->status->value === 'active' ? __('admin.deactivate') : __('admin.reactivate') }}</button></form>@endif @endcan</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
