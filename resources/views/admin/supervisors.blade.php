@extends('layouts.app')
@section('title', __('admin.supervisors'))
@section('content')
    <x-ui.page-header :title="__('admin.supervisors')" />
    <p class="alert alert-warning mb-4">{{ __('admin.supervisors_note') }}</p>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach
    @can('platform.accounts.manage')<form method="POST" action="{{ route('platform.supervisors.store') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_16rem_auto] sm:items-end">@csrf
        <div><label for="email" class="label">{{ __('community.user_email') }}</label><input id="email" name="email" type="email" required class="input"></div>
        <div><label for="district_location_id" class="label">{{ __('admin.district') }}</label><select id="district_location_id" name="district_location_id" class="input">@foreach ($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
        <button class="btn btn-primary"><x-ui.icon name="plus" class="size-4" />{{ __('crud.actions.add') }}</button></form>@endcan
    <div class="card overflow-hidden">
        @if ($links->isEmpty())
            <x-ui.empty icon="pin" :title="__('crud.empty.title')" :body="__('crud.empty.body')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.email') }}</th><th scope="col">{{ __('admin.district') }}</th><th scope="col" class="table-sticky-end text-right"><span class="sr-only">{{ __('admin.actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($links as $l)
                        <tr>
                            <td><x-ui.cell-icon icon="pin" :text="$l->user?->first_name.' '.$l->user?->last_name">{{ $l->user?->first_name }} {{ $l->user?->last_name }}</x-ui.cell-icon></td>
                            <td><span class="block max-w-56 truncate" title="{{ $l->user?->email }}">{{ $l->user?->email }}</span></td>
                            <td class="whitespace-nowrap">{{ $l->districtLocation?->name }}</td>
                            <td class="table-sticky-end text-right">@can('platform.accounts.manage')<x-ui.confirm-delete :action="route('platform.supervisors.destroy', $l->id)" :compact="true" :name="$l->user?->first_name.' '.$l->user?->last_name" />@endcan</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endsection
