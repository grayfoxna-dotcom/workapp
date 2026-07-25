@props([
    'label',
    'value',
    'change' => null,
    'trend' => 'up',
    'tone' => 'brand',
    'icon' => '↗',
])

<article {{ $attributes->class(['ui-stat', "ui-stat--{$tone}"]) }}>
    <span class="ui-stat__icon" aria-hidden="true">{{ $icon }}</span>
    <div>
        <p>{{ $label }}</p>
        <strong>{{ $value }}</strong>
        @if($change)
            <small class="ui-stat__change ui-stat__change--{{ $trend }}">
                {{ $trend === 'up' ? '↑' : ($trend === 'down' ? '↓' : '–') }} {{ $change }}
            </small>
        @endif
    </div>
</article>
