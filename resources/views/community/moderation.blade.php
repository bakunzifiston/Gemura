@extends('layouts.app')
@section('title', __('nav.moderation'))
@section('content')
    <h1 class="page-title">{{ __('nav.moderation') }}</h1>
    @foreach (['email', 'points', 'reason', 'reward_type', 'referrer_email', 'referred_email', 'status', 'referred_id'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    <section class="mt-4 grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('platform.community.points') }}" class="grid gap-2 card p-4">@csrf<h2 class="section-title">{{ __('community.award_points') }}</h2>
            <label class="text-sm" for="p_email">{{ __('community.user_email') }}</label><input id="p_email" name="email" type="email" required class="input">
            <label class="text-sm" for="p_points">{{ __('community.points_signed') }}</label><input id="p_points" name="points" type="number" required class="input">
            <label class="text-sm" for="p_reason">{{ __('market.reason') }}</label><input id="p_reason" name="reason" maxlength="255" required class="input"><button class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form>
        <form method="POST" action="{{ route('platform.community.reward') }}" class="grid gap-2 card p-4">@csrf<h2 class="section-title">{{ __('community.grant_reward') }}</h2>
            <label class="text-sm" for="r_email">{{ __('community.user_email') }}</label><input id="r_email" name="email" type="email" required class="input">
            <label class="text-sm" for="r_type">{{ __('community.reward_type') }}</label><input id="r_type" name="reward_type" maxlength="50" required class="input">
            <label class="text-sm" for="r_amount">{{ __('community.amount') }}</label><input id="r_amount" name="amount" type="number" step="0.01" min="0" class="input">
            <label class="text-sm" for="r_points">{{ __('community.pts') }}</label><input id="r_points" name="points" type="number" min="0" class="input"><button class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form>
        <form method="POST" action="{{ route('platform.community.referral') }}" class="grid gap-2 card p-4">@csrf<h2 class="section-title">{{ __('community.record_referral') }}</h2>
            <label class="text-sm" for="f_a">{{ __('community.referrer_email') }}</label><input id="f_a" name="referrer_email" type="email" required class="input">
            <label class="text-sm" for="f_b">{{ __('community.referred_email') }}</label><input id="f_b" name="referred_email" type="email" required class="input"><button class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form>
    </section>
    <form method="GET" class="mt-6 flex items-end gap-3"><div><label for="status" class="label">{{ __('resources.milk-sales.fields.status') }}</label>
        <select id="status" name="status" class="input"><option value="">{{ __('market.all') }}</option>@foreach (\App\Enums\FeedPostStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ __('enums.FeedPostStatus.'.$s->value) }}</option>@endforeach</select></div><button class="btn btn-secondary btn-sm">{{ __('crud.search') }}</button></form>
    <ul class="mt-4 space-y-3">
        @foreach ($posts as $post)
            <li class="card p-4 text-sm"><p class="font-medium">{{ $post->user?->first_name }} {{ mb_substr((string) $post->user?->last_name, 0, 1) }}. · {{ __('enums.FeedPostStatus.'.$post->status->value) }} · {{ $post->created_at->format('Y-m-d H:i') }}</p>
                <p class="mt-1 whitespace-pre-line">{{ \Illuminate\Support\Str::limit((string) $post->content, 300) }}</p>
                <form method="POST" action="{{ route('platform.community.post', $post->id) }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf
                    <select name="status" aria-label="{{ __('resources.milk-sales.fields.status') }}" class="input input-sm mt-0 w-auto">@foreach (\App\Enums\FeedPostStatus::cases() as $s)<option value="{{ $s->value }}" @selected($post->status === $s)>{{ __('enums.FeedPostStatus.'.$s->value) }}</option>@endforeach</select>
                    <input name="reason" aria-label="{{ __('market.reason') }}" placeholder="{{ __('market.reason') }}" minlength="3" maxlength="255" required class="input input-sm mt-0 w-auto"><button class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form></li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
