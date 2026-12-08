@props(['name', 'label', 'value' => null, 'required' => false, 'rows' => 3])
<div {{ $attributes->only('class')->merge(['class' => 'field']) }}>
    <label for="{{ $name }}">{{ $label }}@if ($required) <span class="required">*</span>@endif</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->except('class')->class(['input', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
