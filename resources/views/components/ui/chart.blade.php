@props(['config', 'label'])
<div {{ $attributes->merge(['class' => 'chart-box']) }}>
    <canvas data-chart="{{ json_encode($config) }}" role="img" aria-label="{{ $label }}"></canvas>
</div>
