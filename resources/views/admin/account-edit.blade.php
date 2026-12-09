@extends('layouts.app')
@section('title', __('crud.actions.edit').' '.$account->name)
@section('content')
    <nav class="text-sm text-slate-500"><a class="hover:underline" href="{{ route('platform.accounts.index') }}">{{ __('admin.accounts') }}</a> / <a class="hover:underline" href="{{ route('platform.accounts.show', $account->id) }}">{{ $account->name }}</a></nav>
    <h1 class="page-title mt-1">{{ __('crud.actions.edit') }} <span class="text-sm font-normal text-slate-500">{{ $account->code }}</span></h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('admin.account_edit_hint') }}</p>
    <form method="POST" action="{{ route('platform.accounts.update', $account->id) }}" class="card mt-4 grid max-w-xl gap-4 p-5">@csrf @method('PUT')
        <div><label for="name" class="label">{{ __('admin.name') }}</label><input id="name" name="name" required minlength="2" maxlength="150" value="{{ old('name', $account->name) }}" class="input">@error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label for="operational_district_id" class="label">{{ __('admin.district') }}</label><select id="operational_district_id" name="operational_district_id" class="input"><option value="">—</option>@foreach ($districts as $d)<option value="{{ $d->id }}" @selected(old('operational_district_id', $account->operational_district_id) === $d->id)>{{ $d->name }}</option>@endforeach</select>@error('operational_district_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div class="flex justify-end gap-2"><a href="{{ route('platform.accounts.show', $account->id) }}" class="btn btn-ghost">{{ __('crud.actions.cancel') }}</a><button class="btn btn-primary">{{ __('crud.actions.save') }}</button></div>
    </form>
@endsection
