@props([
    'tone' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $icons = ['info' => 'i', 'success' => '✓', 'warning' => '!', 'danger' => '×'];
@endphp

<div {{ $attributes->class(['ui-alert', "ui-alert--{$tone}"]) }} role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
    <span class="ui-alert__icon" aria-hidden="true">{{ $icons[$tone] ?? 'i' }}</span>
    <div>
        @if($title)
            <strong>{{ $title }}</strong>
        @endif
        <div class="ui-alert__content">{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button type="button" aria-label="Đóng thông báo" data-ui-dismiss>×</button>
    @endif
</div>
