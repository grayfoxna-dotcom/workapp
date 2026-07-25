@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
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
    <input
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        @required($required)
        aria-invalid="{{ $message ? 'true' : 'false' }}"
        @if($message) aria-describedby="{{ $name }}-error" @elseif($hint) aria-describedby="{{ $name }}-hint" @endif
        {{ $attributes->class(['ui-control', 'is-invalid' => $message]) }}
    >
    @if($message)
        <small class="ui-field__message ui-field__message--error" id="{{ $name }}-error">{{ $message }}</small>
    @elseif($hint)
        <small class="ui-field__message" id="{{ $name }}-hint">{{ $hint }}</small>
    @endif
</label>
