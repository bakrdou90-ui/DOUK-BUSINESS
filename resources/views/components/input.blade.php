@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'step' => null])
@php($id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)))
<div {{ $attributes->only('class')->merge(['class' => 'field']) }}>
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="required">*</span>@endif</label>
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if ($step) step="{{ $step }}" @endif
           @required($required)
           {{ $attributes->except(['class', 'id'])->class(['input', 'is-invalid' => $errors->has($name)]) }}>
    @if ($hint)<p class="field-hint">{{ $hint }}</p>@endif
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
