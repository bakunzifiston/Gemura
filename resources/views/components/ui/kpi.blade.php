@props(['label', 'value', 'icon' => 'chart', 'hint' => null, 'href' => null, 'trend' => null])
@php
    $tag = $href ? 'a' : 'div';
    $unit = null;
    if (preg_match('/^(.+?)\s([A-Za-z]{1,4})$/u', (string) $value, $m)) {
        [$value, $unit] = [$m[1], $m[2]];
    }
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="kpi">
    <span class="kpi-icon"><x-ui.icon :name="$icon" class="size-4" /></span>
    <span class="min-w-0">
        <span class="kpi-label block">{{ $label }}</span>
        <span class="kpi-value block">{{ $value }}@if ($unit)<span class="ml-1 text-sm font-medium text-slate-500">{{ $unit }}</span>@endif</span>
        @if ($hint)<span class="kpi-hint block">{{ $hint }}</span>@endif
        @if ($trend)<span class="block text-[11px] font-medium {{ $trend['tone'] === 'success' ? 'text-green-700' : ($trend['tone'] === 'danger' ? 'text-red-600' : 'text-slate-500') }}">{{ $trend['text'] }}</span>@endif
    </span>
</{{ $tag }}>
