@props([
    'name',
    'src' => null,
    'size' => 'md',
    'status' => null,
])

@php
    $initials = collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->class(['ui-avatar', "ui-avatar--{$size}"]) }} title="{{ $name }}" aria-label="{{ $name }}">
    @if($src)
        <img src="{{ $src }}" alt="">
    @else
        {{ $initials }}
    @endif
    @if($status)
        <i class="ui-avatar__status ui-avatar__status--{{ $status }}" aria-label="{{ $status }}"></i>
    @endif
</span>
