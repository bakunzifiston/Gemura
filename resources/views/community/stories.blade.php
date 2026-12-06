@extends('layouts.app')
@section('title', __('nav.stories'))
@section('content')
    <h1 class="page-title">{{ __('nav.stories') }}</h1>
    <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 card p-4 sm:grid-cols-[1fr_16rem_auto] sm:items-end">@csrf
        <div><label for="content" class="label">{{ __('community.story_text') }}</label><input id="content" name="content" maxlength="300" value="{{ old('content') }}" class="input">@error('content')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label for="image" class="label">{{ __('community.image') }}</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="file-input">@error('image')<p class="field-error">{{ $message }}</p>@enderror</div>
        <button class="btn btn-primary">{{ __('community.publish') }}</button>
    </form>
    <p class="mt-2 text-xs text-slate-500">{{ __('community.story_note') }}</p>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($stories as $s)
            <li class="card p-3 text-sm"><p class="font-medium">{{ $s->user?->first_name }} {{ mb_substr((string) $s->user?->last_name, 0, 1) }}.</p>
                @if ($s->media_url)<img src="{{ route('stories.media', $s->id) }}" alt="" loading="lazy" class="mt-2 max-h-56 rounded">@endif
                @if ($s->content)<p class="mt-2">{{ $s->content }}</p>@endif
                <p class="mt-1 text-xs text-slate-500">{{ __('community.expires') }} {{ $s->expires_at->format('Y-m-d H:i') }}</p>
                @if ($s->user_id === auth()->id())<form method="POST" action="{{ route('stories.destroy', $s->id) }}" class="mt-1">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">{{ __('crud.actions.delete') }}</button></form>@endif</li>
        @empty<li class="card p-6 text-sm text-slate-500">{{ __('community.none_stories') }}</li>@endforelse
    </ul>
@endsection
