@props(['title', 'description' => null, 'crumbs' => []])
<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    @if ($crumbs !== [])
        <nav class="mb-2 flex flex-wrap items-center gap-1 text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}">
            @foreach ($crumbs as [$text, $url])
                @if ($url)<a href="{{ $url }}" class="hover:text-slate-800 hover:underline">{{ $text }}</a>@else<span class="text-slate-700" aria-current="page">{{ $text }}</span>@endif
                @unless ($loop->last)<x-ui.icon name="chevron-right" class="size-3.5 text-slate-400" />@endunless
            @endforeach
        </nav>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="page-title">{{ $title }}</h1>
            @if ($description)<p class="page-subtitle">{{ $description }}</p>@endif
        </div>
        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </div>
</div>
