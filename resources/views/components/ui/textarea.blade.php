@props([
    'label',
    'name',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'rows' => 4,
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
    <textarea
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @required($required)
        aria-invalid="{{ $message ? 'true' : 'false' }}"
        {{ $attributes->class(['ui-control', 'is-invalid' => $message]) }}
    >{{ old($name, $value) }}</textarea>
    @if($message)
        <small class="ui-field__message ui-field__message--error">{{ $message }}</small>
    @elseif($hint)
        <small class="ui-field__message">{{ $hint }}</small>
    @endif
</label>
