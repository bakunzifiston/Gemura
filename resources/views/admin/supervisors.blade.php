@extends('layouts.app')
@section('title', __('admin.supervisors'))
@section('content')
    <h1 class="page-title">{{ __('admin.supervisors') }}</h1>
    <p class="mt-2 alert alert-warning">{{ __('admin.supervisors_note') }}</p>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    @can('platform.accounts.manage')<form method="POST" action="{{ route('platform.supervisors.store') }}" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[1fr_16rem_auto] sm:items-end">@csrf
        <div><label for="email" class="label">{{ __('community.user_email') }}</label><input id="email" name="email" type="email" required class="input"></div>
        <div><label for="district_location_id" class="label">{{ __('admin.district') }}</label><select id="district_location_id" name="district_location_id" class="input">@foreach ($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div><button class="btn btn-primary">{{ __('crud.actions.add') }}</button></form>@endcan
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.district') }}</th><th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead><tbody>@foreach ($links as $l)<tr><td><x-ui.cell-icon icon="pin">{{ $l->user?->first_name }} {{ $l->user?->last_name }}</x-ui.cell-icon></td><td>{{ $l->user?->email }}</td><td>{{ $l->districtLocation?->name }}</td><td>@can('platform.accounts.manage')<form method="POST" action="{{ route('platform.supervisors.destroy', $l->id) }}">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm">{{ __('crud.actions.delete') }}</button></form>@endcan</td></tr>@endforeach</tbody></table></div>
@endsection
