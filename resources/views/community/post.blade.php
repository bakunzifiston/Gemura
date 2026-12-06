@extends('layouts.app')
@section('title', __('community.post'))
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('feed.index') }}" class="hover:underline">{{ __('community.feed') }}</a></nav>
    <div class="mt-2">@include('community._card', ['post' => $post->setAttribute('liked', $liked)->setAttribute('bookmarked', $bookmarked)])</div>
    @if ($post->user_id === auth()->id())
        <div class="mt-3 flex flex-wrap gap-3 card p-4">
            <form method="POST" action="{{ route('feed.update', $post->id) }}" class="flex-1">@csrf @method('PUT')
                <label for="edit_content" class="label">{{ __('crud.actions.edit') }}</label>
                <textarea id="edit_content" name="content" rows="2" maxlength="2000" class="input">{{ old('content', $post->content) }}</textarea>@error('content')<p class="field-error">{{ $message }}</p>@enderror
                <button class="mt-2 btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button></form>
            <x-ui.confirm-delete :action="route('feed.destroy', $post->id)" />
        </div>
    @endif
    @foreach (['post', 'comment', 'parent_comment_id'] as $k)@error($k)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
    <section class="mt-6" aria-labelledby="comments"><h2 id="comments" class="section-title">{{ __('community.comments') }}</h2>
        <ul class="mt-2 space-y-3">
            @foreach ($tops as $c)
                <li class="card p-3 text-sm">
                    <p class="font-medium">{{ $c->user?->first_name }} {{ mb_substr((string) $c->user?->last_name, 0, 1) }}. <span class="font-normal text-slate-500">{{ $c->created_at->format('Y-m-d H:i') }}</span></p>
                    <p class="mt-1 whitespace-pre-line">{{ $c->content }}</p>
                    @if ($c->user_id === auth()->id())<form method="POST" action="{{ route('feed.comment.destroy', $c->id) }}" class="mt-1">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">{{ __('crud.actions.delete') }}</button></form>@endif
                    <ul class="ml-4 mt-2 space-y-2 border-l border-slate-200 pl-3">
                        @foreach ($replies[$c->id] ?? [] as $r)
                            <li><p class="font-medium">{{ $r->user?->first_name }} {{ mb_substr((string) $r->user?->last_name, 0, 1) }}.</p><p class="whitespace-pre-line">{{ $r->content }}</p>
                                @if ($r->user_id === auth()->id())<form method="POST" action="{{ route('feed.comment.destroy', $r->id) }}">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">{{ __('crud.actions.delete') }}</button></form>@endif</li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('feed.comment', $post->id) }}" class="mt-2 flex gap-2">@csrf<input type="hidden" name="parent_comment_id" value="{{ $c->id }}">
                        <label class="sr-only" for="reply-{{ $c->id }}">{{ __('community.reply') }}</label><input id="reply-{{ $c->id }}" name="content" maxlength="1000" required class="input input-sm mt-0 flex-1"><button class="btn btn-secondary btn-sm">{{ __('community.reply') }}</button></form>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('feed.comment', $post->id) }}" class="mt-4 card p-4">@csrf
            <label for="new_comment" class="label">{{ __('community.add_comment') }}</label><textarea id="new_comment" name="content" rows="2" maxlength="1000" required class="input"></textarea>
            <button class="mt-2 btn btn-primary">{{ __('community.comment') }}</button></form>
    </section>
@endsection
