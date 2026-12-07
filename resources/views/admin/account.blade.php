@extends('layouts.app')
@section('title', $account->name)
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a class="hover:underline" href="{{ route('platform.accounts.index') }}">{{ __('admin.accounts') }}</a></nav>
    <h1 class="page-title mt-1">{{ $account->name }} <span class="text-sm font-normal text-slate-500">{{ $account->code }} · {{ $account->type->value }} · {{ __('enums.AccountStatus.'.$account->status->value) }}</span></h1>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    @can('platform.accounts.manage')<form method="POST" action="{{ route('platform.accounts.status', $account->id) }}" class="mt-4 flex flex-wrap items-end gap-3 card p-4">@csrf
        <div><label for="status" class="label">{{ __('admin.status') }}</label><select id="status" name="status" class="input">@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected($account->status->value === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div>
        <div class="flex-1"><label for="reason" class="label">{{ __('market.reason') }}</label><input id="reason" name="reason" required minlength="3" maxlength="255" class="input"></div><button class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form>@endcan
    <h2 class="mt-6 text-base font-semibold">{{ __('admin.members') }}</h2>
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.role') }}</th><th scope="col">{{ __('admin.status') }}</th></tr></thead><tbody>@foreach ($members as $m)<tr><td><x-ui.cell-icon icon="user">{{ $m->first_name }} {{ $m->last_name }}</x-ui.cell-icon></td><td>{{ $m->email }}</td><td>{{ $m->role }}</td><td>{{ $m->status }}</td></tr>@endforeach</tbody></table></div>
@endsection
