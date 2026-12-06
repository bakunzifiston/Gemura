@props(['title', 'body' => null, 'icon' => 'inbox'])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <span class="empty-icon"><x-ui.icon :name="$icon" class="size-6" /></span>
    <p class="mt-3 text-sm font-semibold text-slate-900">{{ $title }}</p>
    @if ($body)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $body }}</p>@endif
    {{ $slot }}
</div>
