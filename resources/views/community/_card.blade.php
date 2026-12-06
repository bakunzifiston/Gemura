<article class="card p-4" aria-label="{{ __('community.post') }}">
    <header class="flex items-center justify-between text-sm"><span class="font-medium">{{ $post->user?->first_name }} {{ mb_substr((string) $post->user?->last_name, 0, 1) }}.</span><time class="text-slate-500" datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->format('Y-m-d H:i') }}</time></header>
    @if ($post->content)<p class="mt-2 whitespace-pre-line text-sm">{{ $post->content }}</p>@endif
    @if ($post->media_url)<img src="{{ route('feed.media', $post->id) }}" alt="" loading="lazy" class="mt-2 max-h-80 rounded">@endif
    @if ($post->hashtags)<p class="mt-2 text-sm text-brand-700">@foreach (explode(' ', $post->hashtags) as $tag)<a class="mr-2 hover:underline" href="{{ route('feed.index', ['tag' => ltrim($tag, '#')]) }}">{{ $tag }}</a>@endforeach</p>@endif
    @if ($post->location)<p class="mt-1 text-xs text-slate-500">{{ $post->location }}</p>@endif
    <footer class="mt-3 flex flex-wrap items-center gap-3 text-sm">
        <form method="POST" action="{{ route('feed.like', $post->id) }}">@csrf<button class="btn btn-secondary btn-sm" aria-pressed="{{ ($post->liked ?? false) ? 'true' : 'false' }}">{{ __('community.like') }} · {{ $post->likes_count }}</button></form>
        <form method="POST" action="{{ route('feed.share', $post->id) }}">@csrf<button class="btn btn-secondary btn-sm">{{ __('community.share') }} · {{ $post->shares_count }}</button></form>
        <form method="POST" action="{{ route('feed.bookmark', $post->id) }}">@csrf<button class="btn btn-secondary btn-sm" aria-pressed="{{ ($post->bookmarked ?? false) ? 'true' : 'false' }}">{{ __('community.bookmark') }} · {{ $post->bookmarks_count }}</button></form>
        <a href="{{ route('feed.show', $post->id) }}" class="text-brand-700 hover:underline">{{ __('community.comments') }}@isset($post->comments_count) · {{ $post->comments_count }}@endisset</a>
    </footer>
</article>
