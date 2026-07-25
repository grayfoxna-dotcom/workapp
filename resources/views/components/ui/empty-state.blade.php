@props([
    'icon' => '◇',
    'title',
    'description' => null,
])

<div {{ $attributes->class(['ui-empty']) }}>
    <span class="ui-empty__icon" aria-hidden="true">{{ $icon }}</span>
    <h3>{{ $title }}</h3>
    @if($description)
        <p>{{ $description }}</p>
    @endif
    @isset($actions)
        <div class="ui-empty__actions">{{ $actions }}</div>
    @endisset
</div>
