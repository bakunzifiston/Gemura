@extends('layouts.app')
@section('title', __('admin.members'))
@section('content')
    <x-ui.page-header :title="__('admin.members')" />
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach
    @if ($canAdd)
    <form method="POST" action="{{ route('members.store') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end">@csrf
        <div><label for="email" class="label">{{ __('community.user_email') }}</label><input id="email" name="email" type="email" required value="{{ old('email') }}" class="input"></div>
        <div><label for="platform_role_id" class="label">{{ __('admin.role') }}</label><select id="platform_role_id" name="platform_role_id" class="input">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
        <button class="btn btn-primary"><x-ui.icon name="plus" class="size-4" />{{ __('admin.add_member') }}</button>
    </form>
    @endif
    <div class="card overflow-hidden">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" :title="__('crud.empty.title')" :body="__('crud.empty.body')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.role') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col" class="table-sticky-end text-right"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($members as $m)
                        <tr>
                            <td><x-ui.cell-icon icon="user" :text="$m->user?->first_name.' '.$m->user?->last_name">{{ $m->user?->first_name }} {{ $m->user?->last_name }}</x-ui.cell-icon></td>
                            <td><span class="block max-w-56 truncate" title="{{ $m->user?->email }}">{{ $m->user?->email ?: '—' }}</span></td>
                            <td><x-ui.badge tone="brand">{{ $m->platformRole?->name ?? $m->role }}</x-ui.badge></td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($m->status->value)">{{ __('enums.UserAccountStatus.'.$m->status->value) }}</x-ui.badge></td>
                            <td class="table-sticky-end text-right">@if ($canManage && $m->user_id !== $me)<form method="POST" action="{{ route('members.status', $m->id) }}" class="inline">@csrf<input type="hidden" name="active" value="{{ $m->status->value === 'active' ? 0 : 1 }}"><button class="btn btn-secondary btn-sm whitespace-nowrap">{{ $m->status->value === 'active' ? __('admin.deactivate') : __('admin.reactivate') }}</button></form>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endsection
