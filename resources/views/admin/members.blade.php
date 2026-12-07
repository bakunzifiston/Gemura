@extends('layouts.app')
@section('title', __('admin.members'))
@section('content')
    <h1 class="page-title">{{ __('admin.members') }}</h1>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    @if ($canAdd)
    <form method="POST" action="{{ route('members.store') }}" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end">@csrf
        <div><label for="email" class="label">{{ __('community.user_email') }}</label><input id="email" name="email" type="email" required value="{{ old('email') }}" class="input"></div>
        <div><label for="platform_role_id" class="label">{{ __('admin.role') }}</label><select id="platform_role_id" name="platform_role_id" class="input">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
        <button class="btn btn-primary">{{ __('admin.add_member') }}</button>
    </form>
    @endif
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.role') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead><tbody>@foreach ($members as $m)<tr><td><x-ui.cell-icon icon="user">{{ $m->user?->first_name }} {{ $m->user?->last_name }}</x-ui.cell-icon></td><td>{{ $m->user?->email }}</td><td>{{ $m->platformRole?->name ?? $m->role }}</td><td>{{ __('enums.UserAccountStatus.'.$m->status->value) }}</td>
        <td>@if ($canManage && $m->user_id !== $me)<form method="POST" action="{{ route('members.status', $m->id) }}">@csrf<input type="hidden" name="active" value="{{ $m->status->value === 'active' ? 0 : 1 }}"><button class="btn btn-secondary btn-sm">{{ $m->status->value === 'active' ? __('admin.deactivate') : __('admin.reactivate') }}</button></form>@endif</td></tr>@endforeach</tbody></table></div>
@endsection
