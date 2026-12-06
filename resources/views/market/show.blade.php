@extends('layouts.app')
@section('title', $product->name)
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('marketplace.index') }}" class="hover:underline">{{ __('market.marketplace') }}</a></nav>
    <h1 class="page-title mt-1">{{ $product->name }}</h1>
    <p class="text-sm text-slate-500">{{ $product->seller_name }}</p>
    <p class="mt-2 whitespace-pre-line text-sm">{{ $product->description }}</p>
    <p class="mt-3 text-2xl font-semibold">{{ number_format((float) $product->price, 2) }} RWF</p>
    @error('lines')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror
    @can('create', \App\Models\Order::class)
        @if ($product->account_id !== app(\App\Authorization\ActiveAccountContext::class)->accountId())
            <form method="POST" action="{{ route('marketplace.order') }}" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[8rem_1fr_auto] sm:items-end">@csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div><label for="quantity" class="label">{{ __('market.quantity') }}</label><input id="quantity" name="quantity" type="number" min="1" max="{{ (int) $product->stock_quantity }}" value="{{ old('quantity', 1) }}" required class="input">@error('quantity')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="shipping_address" class="label">{{ __('resources.orders.fields.shipping_address') }}</label><input id="shipping_address" name="shipping_address" type="text" maxlength="500" value="{{ old('shipping_address') }}" required class="input">@error('shipping_address')<p class="field-error">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary">{{ __('market.place_order') }}</button>
            </form>
        @endif
    @endcan
@endsection
