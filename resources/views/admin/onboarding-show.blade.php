@extends('layouts.app')
@section('title', $s->submission_code)
@section('content')
    <nav class="text-sm text-slate-500"><a class="hover:underline" href="{{ route('platform.onboarding.index') }}">{{ __('admin.onboarding') }}</a></nav>
    <h1 class="page-title mt-1">{{ $s->business_name }} <span class="text-sm font-normal text-slate-500">{{ $s->submission_code }}</span></h1>
    @foreach (['email','platform_role_id','member','reason','user','account','status','district_location_id','review_status','review_notes'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    <dl class="mt-4 grid gap-3 card p-5 text-sm sm:grid-cols-2">
        <div><dt class="text-xs uppercase text-slate-500">{{ __('admin.manager') }}</dt><dd>{{ $s->manager_first_name }} {{ $s->manager_last_name }}</dd></div>
        <div><dt class="text-xs uppercase text-slate-500">{{ __('admin.id_number') }}</dt><dd>{{ $maskedId }}</dd></div>
        <div><dt class="text-xs uppercase text-slate-500">{{ __('admin.decision') }}</dt><dd>{{ $s->final_decision }} ({{ $s->pass_count }})</dd></div>
        <div><dt class="text-xs uppercase text-slate-500">{{ __('admin.status') }}</dt><dd>{{ __('enums.MccOnboardingReviewStatus.'.$s->review_status->value) }}</dd></div>
        @if ($s->review_notes)<div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-500">{{ __('admin.review_notes') }}</dt><dd class="whitespace-pre-line">{{ $s->review_notes }}</dd></div>@endif
    </dl>
    <form method="POST" action="{{ route('platform.onboarding.review', $s->id) }}" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[14rem_1fr_auto] sm:items-end">@csrf
        <div><label for="review_status" class="label">{{ __('admin.status') }}</label><select id="review_status" name="review_status" class="input">@foreach (['approved','rejected','needs_changes'] as $t)<option value="{{ $t }}">{{ __('enums.MccOnboardingReviewStatus.'.$t) }}</option>@endforeach</select></div>
        <div><label for="review_notes" class="label">{{ __('admin.review_notes') }}</label><input id="review_notes" name="review_notes" maxlength="1000" class="input"></div><button class="btn btn-primary">{{ __('crud.actions.save') }}</button></form>
@endsection
