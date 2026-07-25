@props([
    'value' => 0,
    'label' => null,
    'tone' => 'brand',
    'showValue' => true,
])

@php
    $percentage = max(0, min(100, (int) $value));
@endphp

<div {{ $attributes->class(['ui-progress']) }}>
    @if($label || $showValue)
        <span class="ui-progress__meta">
            <span>{{ $label }}</span>
            @if($showValue)
                <strong>{{ $percentage }}%</strong>
            @endif
        </span>
    @endif
    <span
        class="ui-progress__track"
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $percentage }}"
    >
        <i class="ui-progress__bar ui-progress__bar--{{ $tone }}" style="width: {{ $percentage }}%"></i>
    </span>
</div>
