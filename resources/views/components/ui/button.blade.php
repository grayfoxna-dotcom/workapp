@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'iconOnly' => false,
    'type' => 'button',
])

@php
    $classes = collect([
        'ui-button',
        "ui-button--{$variant}",
        "ui-button--{$size}",
        $iconOnly ? 'ui-button--icon' : null,
    ])->filter()->implode(' ');
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        {{ $slot }}
    </button>
@endif
