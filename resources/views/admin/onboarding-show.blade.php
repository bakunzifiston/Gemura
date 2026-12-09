@extends('layouts.app')
@section('title', $s->submission_code)
@section('content')
    <nav class="text-sm text-slate-500"><a class="hover:underline" href="{{ route('platform.onboarding.index') }}">{{ __('admin.onboarding') }}</a></nav>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    @if (session('temporary_password'))<div role="status" class="mt-3 alert alert-success"><p>{{ __('admin.temp_password_once', ['phone' => $s->manager_phone]) }}</p><p class="mt-1 font-mono text-base font-semibold select-all">{{ session('temporary_password') }}</p></div>@endif
    <header class="card mt-2 border-t-4 border-t-brand-600 flex flex-wrap items-center gap-4 p-5">
        <div class="min-w-0 flex-1">
            <h1 class="page-title flex items-center gap-2 truncate"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon name="building" class="size-5" /></span>{{ $s->business_name }}</h1>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500"><span class="font-mono">{{ $s->submission_code }}</span><x-ui.badge :tone="\App\Support\StatusTone::for($s->review_status->value)">{{ __('enums.MccOnboardingReviewStatus.'.$s->review_status->value) }}</x-ui.badge></p>
            @if ($s->review_notes)<p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $s->review_notes }}</p>@endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($s->linked_account_id)<a class="btn btn-secondary btn-sm" href="{{ route('platform.accounts.show', $s->linked_account_id) }}">{{ __('admin.open_account') }}</a>@endif
            <a href="{{ route('platform.onboarding.edit', $s->id) }}" class="btn btn-primary btn-sm"><x-ui.icon name="pencil" class="size-4" />{{ __('mcc_wizard.edit_info') }}</a>
        </div>
    </header>
    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
        <div>@include('admin.onboarding-details', ['details' => $details])</div>
        <form method="POST" action="{{ route('platform.onboarding.review', $s->id) }}" class="card grid gap-3 p-4 lg:sticky lg:top-4">@csrf
            <div><label for="review_status" class="label">{{ __('admin.status') }}</label><select id="review_status" name="review_status" class="input">@foreach (['approved','rejected','needs_changes'] as $t)<option value="{{ $t }}">{{ __('enums.MccOnboardingReviewStatus.'.$t) }}</option>@endforeach</select></div>
            <div><label for="review_notes" class="label">{{ __('admin.review_notes') }}</label><textarea id="review_notes" name="review_notes" rows="3" maxlength="1000" class="input"></textarea></div>
            <button class="btn btn-primary">{{ __('crud.actions.save') }}</button>
        </form>
    </div>
@endsection
