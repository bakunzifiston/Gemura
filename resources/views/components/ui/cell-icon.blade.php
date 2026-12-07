@props(['icon' => 'file', 'text' => null])
<span class="flex items-center gap-3">
    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" class="size-4" /></span>
    <span class="min-w-0 max-w-64 truncate font-medium text-slate-900" @if ($text) title="{{ $text }}" @endif>{{ $slot }}</span>
</span>
