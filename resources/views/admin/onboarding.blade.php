@extends('layouts.app')
@section('title', __('admin.onboarding'))
@section('content')
    <x-ui.page-header :title="__('admin.onboarding')"><x-slot:actions><a href="{{ route('platform.onboarding.create') }}" class="btn btn-primary btn-sm"><x-ui.icon name="plus" class="size-4" />{{ __('admin.onboarding_new') }}</a></x-slot:actions></x-ui.page-header>
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div><label for="status" class="label text-xs text-slate-500">{{ __('admin.status') }}</label><select id="status" name="status" class="input input-sm w-auto"><option value="">{{ __('market.all') }}</option>@foreach (\App\Enums\MccOnboardingReviewStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ __('enums.MccOnboardingReviewStatus.'.$s->value) }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        @if ($status)<a href="{{ route('platform.onboarding.index') }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($items->isEmpty())
            <x-ui.empty icon="inbox" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.business') }}</th><th scope="col">{{ __('admin.code') }}</th><th scope="col">{{ __('admin.decision') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col">{{ __('admin.when') }}</th><th scope="col" class="table-sticky-end text-right">{{ __('crud.actions.actions') }}</th></tr></thead>
                <tbody>
                    @foreach ($items as $i)
                        <tr>
                            <td><x-ui.cell-icon icon="inbox" :text="$i->business_name"><a class="hover:text-brand-700 hover:underline" href="{{ route('platform.onboarding.show', $i->id) }}">{{ $i->business_name }}</a></x-ui.cell-icon></td>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $i->submission_code }}</td>
                            <td class="whitespace-nowrap">{{ $i->final_decision }} ({{ $i->pass_count }})</td>
                            <td><x-ui.badge :tone="\App\Support\StatusTone::for($i->review_status->value)">{{ __('enums.MccOnboardingReviewStatus.'.$i->review_status->value) }}</x-ui.badge></td>
                            <td class="whitespace-nowrap text-slate-600">{{ $i->created_at->format('Y-m-d') }}</td>
                            <td class="table-sticky-end whitespace-nowrap text-right"><a href="{{ route('platform.onboarding.show', $i->id) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.view') }}"><x-ui.icon name="eye" class="size-4" /><span class="sr-only">{{ __('crud.actions.view') }} {{ $i->submission_code }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
