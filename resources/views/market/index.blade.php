@extends('layouts.app')
@section('title', __('market.marketplace'))
@section('content')
    <h1 class="page-title">{{ __('market.marketplace') }}</h1>
    <form method="GET" action="{{ route('marketplace.index') }}" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[1fr_14rem_12rem_auto] sm:items-end" role="search">
        <div><label for="q" class="label">{{ __('crud.search') }}</label><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="input"></div>
        <div><label for="category" class="label">{{ __('market.category') }}</label>
            <select id="category" name="category" class="input"><option value="">{{ __('market.all') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="sort" class="label">{{ __('market.sort') }}</label>
            <select id="sort" name="sort" class="input">@foreach (['name', 'price_asc', 'price_desc'] as $o)<option value="{{ $o }}" @selected(($filters['sort'] ?? 'name') === $o)>{{ __('market.sorts.'.$o) }}</option>@endforeach</select></div>
        <button class="btn btn-primary">{{ __('crud.search') }}</button>
    </form>
    @if ($products->isEmpty())
        <p class="mt-6 card p-6 text-sm text-slate-500">{{ __('market.none') }}</p>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($products as $p)
                <li class="overflow-hidden card">
                    <a href="{{ route('marketplace.show', $p->id) }}" class="block">
                        @if ($p->image_id)<img src="{{ route('marketplace.image', $p->image_id) }}" alt="{{ $p->name }}" loading="lazy" class="h-40 w-full object-cover">@else<div class="flex h-40 items-center justify-center bg-slate-100 text-sm text-slate-400">{{ __('market.no_image') }}</div>@endif
                        <div class="p-3"><p class="font-medium">{{ $p->name }}</p><p class="text-sm text-slate-500">{{ $p->seller_name }}</p><p class="mt-1 font-semibold">{{ number_format((float) $p->price, 2) }} RWF</p></div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
@endsection
