@extends('layouts.app')
@section('title', __('nav.rewards'))
@section('content')
    <h1 class="page-title">{{ __('nav.rewards') }}</h1>
    <p class="mt-3 card p-4"><span class="text-sm text-slate-500">{{ __('community.balance') }}</span> <span class="ml-2 text-2xl font-semibold">{{ number_format($balance) }}</span></p>
    <section class="mt-6" aria-labelledby="pts"><h2 id="pts" class="section-title">{{ __('community.points_history') }}</h2>
        <ul class="mt-2 divide-y divide-slate-100 card text-sm">@forelse ($points as $p)<li class="flex justify-between px-4 py-2"><span>{{ $p->reason }} <time class="text-xs text-slate-500">{{ $p->created_at->format('Y-m-d') }}</time></span><span class="{{ $p->points < 0 ? 'text-red-700' : 'text-brand-700' }}">{{ $p->points > 0 ? '+' : '' }}{{ $p->points }}</span></li>@empty<li class="p-4 text-slate-500">{{ __('community.none_points') }}</li>@endforelse</ul></section>
    <section class="mt-6" aria-labelledby="rw"><h2 id="rw" class="section-title">{{ __('community.rewards') }}</h2>
        <ul class="mt-2 divide-y divide-slate-100 card text-sm">@forelse ($rewards as $r)<li class="px-4 py-2">{{ $r->reward_type }}@if ($r->amount !== null) · {{ number_format((float) $r->amount, 2) }} RWF @endif @if ($r->points !== null) · {{ $r->points }} {{ __('community.pts') }} @endif @if ($r->description) · {{ $r->description }} @endif</li>@empty<li class="p-4 text-slate-500">{{ __('community.none_rewards') }}</li>@endforelse</ul></section>
    <section class="mt-6" aria-labelledby="rf"><h2 id="rf" class="section-title">{{ __('community.referrals') }}</h2>
        <ul class="mt-2 divide-y divide-slate-100 card text-sm">@forelse ($referrals as $r)<li class="px-4 py-2">{{ $r->referrer_id === $me ? __('community.you_referred') : __('community.referred_by') }} {{ $r->referrer_id === $me ? $r->referred?->first_name : $r->referrer?->first_name }}</li>@empty<li class="p-4 text-slate-500">{{ __('community.none_referrals') }}</li>@endforelse</ul></section>
@endsection
