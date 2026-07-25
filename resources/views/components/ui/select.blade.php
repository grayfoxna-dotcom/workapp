@props([
    'label',
    'name',
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $message = $error ?: $errors->first($name);
@endphp

<label class="ui-field">
    <span class="ui-field__label">
        {{ $label }}
        @if($required)
            <b aria-hidden="true">*</b>
        @endif
    </span>
    <select
        name="{{ $name }}"
        @required($required)
        aria-invalid="{{ $message ? 'true' : 'false' }}"
        {{ $attributes->class(['ui-control', 'is-invalid' => $message]) }}
    >
        {{ $slot }}
    </select>
    @if($message)
        <small class="ui-field__message ui-field__message--error">{{ $message }}</small>
    @elseif($hint)
        <small class="ui-field__message">{{ $hint }}</small>
    @endif
</label>
