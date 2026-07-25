@props([
    'title' => null,
    'eyebrow' => null,
    'padding' => 'md',
])

<article {{ $attributes->class(["ui-card", "ui-card--pad-{$padding}"]) }}>
    @if($title || $eyebrow || isset($actions))
        <header class="ui-card__header">
            <div>
                @if($eyebrow)
                    <p class="ui-eyebrow">{{ $eyebrow }}</p>
                @endif
                @if($title)
                    <h3>{{ $title }}</h3>
                @endif
            </div>
            @isset($actions)
                <div class="ui-card__actions">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="ui-card__body">{{ $slot }}</div>

    @isset($footer)
        <footer class="ui-card__footer">{{ $footer }}</footer>
    @endisset
</article>
