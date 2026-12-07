@props(['variant' => 'full'])
@if ($variant === 'mark')
    <img src="{{ asset('images/gemura-mark.png') }}" alt="{{ __('auth_ui.app_name') }}" width="256" height="256" {{ $attributes->merge(['class' => 'size-9 object-contain']) }}>
@else
    <img src="{{ asset('images/gemura-logo.png') }}" alt="{{ __('auth_ui.app_name') }} — Milk Collection Services" width="320" height="98" {{ $attributes->merge(['class' => 'h-10 w-auto']) }}>
@endif
