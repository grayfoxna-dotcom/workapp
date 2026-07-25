@props([
    'tone' => 'neutral',
    'dot' => false,
])

<span {{ $attributes->class(['ui-badge', "ui-badge--{$tone}"]) }}>
    @if($dot)
        <i aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
