@props(['title' => null, 'description' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($actions))
        <header class="card-header">
            <div class="min-w-0"><h2 class="section-title">{{ $title }}</h2>@if ($description)<p class="section-subtitle">{{ $description }}</p>@endif</div>
            @isset($actions)<div class="flex shrink-0 items-center gap-2 text-sm">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['card-body' => ! $flush])>{{ $slot }}</div>
</section>
