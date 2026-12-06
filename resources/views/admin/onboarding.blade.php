@extends('layouts.app')
@section('title', __('admin.onboarding'))
@section('content')
    <h1 class="page-title">{{ __('admin.onboarding') }}</h1>
    <form method="GET" class="mt-4 flex items-end gap-3"><div><label for="status" class="label">{{ __('admin.status') }}</label><select id="status" name="status" class="input"><option value="">{{ __('market.all') }}</option>@foreach (\App\Enums\MccOnboardingReviewStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ __('enums.MccOnboardingReviewStatus.'.$s->value) }}</option>@endforeach</select></div><button class="btn btn-secondary btn-sm">{{ __('crud.search') }}</button></form>
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.code') }}</th><th scope="col">{{ __('admin.business') }}</th><th scope="col">{{ __('admin.decision') }}</th><th scope="col">{{ __('admin.status') }}</th><th scope="col">{{ __('admin.when') }}</th></tr></thead><tbody>@foreach ($items as $i)<tr><td><a class="text-brand-700 hover:underline" href="{{ route('platform.onboarding.show', $i->id) }}">{{ $i->submission_code }}</a></td><td>{{ $i->business_name }}</td><td>{{ $i->final_decision }} ({{ $i->pass_count }})</td><td>{{ __('enums.MccOnboardingReviewStatus.'.$i->review_status->value) }}</td><td>{{ $i->created_at->format('Y-m-d') }}</td></tr>@endforeach</tbody></table></div>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
