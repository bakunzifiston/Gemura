@extends('layouts.app')
@section('title', __('admin.role_request.platform_title'))
@section('content')
    <x-ui.page-header :title="__('admin.role_request.platform_title')" :description="__('admin.role_request.platform_hint')" />
    @foreach (['request', 'reason'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach

    <x-ui.card :flush="true">
        @if ($requests === [])
            <x-ui.empty icon="inbox" :title="__('admin.role_request.none_open')" :body="__('admin.role_request.none_open_hint')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.role_request.account') }}</th><th scope="col">{{ __('admin.role_request.person') }}</th><th scope="col">{{ __('admin.role_request.role') }}</th><th scope="col">{{ __('admin.role_request.note') }}</th><th scope="col">{{ __('admin.role_request.date') }}</th><th scope="col" class="table-sticky-end text-right">{{ __('crud.actions.actions') }}</th></tr></thead>
                <tbody>
                    @foreach ($requests as $r)
                        <tr>
                            <td>{{ $r->account_name }}</td><td>{{ $r->user_name }}@if ($r->onboarding_match)<span class="mt-1 block"><x-ui.badge :tone="$r->onboarding_match === 'match' ? 'success' : 'warning'">{{ __('admin.role_request.match_'.$r->onboarding_match) }}</x-ui.badge></span>@endif</td><td>{{ $r->role_before }} → <strong>{{ $r->role }}</strong></td>
                            <td><span class="block max-w-56 truncate" title="{{ $r->note }}">{{ $r->note }}</span></td><td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($r->requested_at)->format('Y-m-d') }}</td>
                            <td class="table-sticky-end">
                                <form method="POST" action="{{ route('platform.role-requests.decide', $r->id) }}" class="flex items-center justify-end gap-2">@csrf
                                    <input name="reason" type="text" maxlength="300" class="input input-sm w-40" placeholder="{{ __('admin.role_request.reason') }}" aria-label="{{ __('admin.role_request.reason') }}">
                                    <button name="decision" value="approve" class="btn btn-primary btn-sm">{{ __('admin.role_request.approve') }}</button>
                                    <button name="decision" value="decline" class="btn btn-danger-outline btn-sm">{{ __('admin.role_request.decline') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </x-ui.card>
@endsection
