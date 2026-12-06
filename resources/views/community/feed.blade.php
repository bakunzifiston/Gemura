@extends('layouts.app')
@section('title', __('community.feed'))
@section('content')
    <h1 class="page-title">{{ __('community.feed') }}</h1>
    <form method="POST" action="{{ route('feed.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 card p-4">@csrf
        <div><label for="content" class="label">{{ __('community.write') }}</label><textarea id="content" name="content" rows="3" maxlength="2000" class="input">{{ old('content') }}</textarea>@error('content')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div class="grid gap-3 sm:grid-cols-3">
            <div><label for="location" class="label">{{ __('community.location') }}</label><input id="location" name="location" type="text" maxlength="120" value="{{ old('location') }}" class="input"></div>
            <div><label for="image" class="label">{{ __('community.image') }}</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="file-input">@error('image')<p class="field-error">{{ $message }}</p>@enderror</div>
            <fieldset><legend class="label">{{ __('community.categories') }}</legend><div class="mt-1 flex flex-wrap gap-3">@foreach ($categories as $c)<label class="flex items-center gap-1 text-sm"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}"> {{ $c->name }}</label>@endforeach</div>@error('category_ids')<p class="field-error">{{ $message }}</p>@enderror</fieldset>
        </div>
        <div><button class="btn btn-primary">{{ __('community.publish') }}</button></div>
    </form>
    <form method="GET" action="{{ route('feed.index') }}" class="card mt-4 flex flex-wrap items-end gap-3 p-4" role="search">
        <div><label for="category" class="label text-xs text-slate-500">{{ __('community.category') }}</label><select id="category" name="category" class="input"><option value="">{{ __('market.all') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="tag" class="label text-xs text-slate-500">{{ __('community.tag') }}</label><input id="tag" name="tag" type="text" maxlength="31" value="{{ $filters['tag'] ?? '' }}" class="input"></div>
        <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="mine" value="1" @checked($filters['mine'] ?? false)> {{ __('community.mine') }}</label>
        <button class="btn btn-secondary btn-sm">{{ __('crud.search') }}</button>
    </form>
    <div class="mt-4 space-y-3">@forelse ($posts as $post)@include('community._card', ['post' => $post])@empty<p class="card p-6 text-sm text-slate-500">{{ __('community.none') }}</p>@endforelse</div>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
