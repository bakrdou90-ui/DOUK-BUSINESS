@props(['name', 'label', 'checked' => false, 'hint' => null])
<div {{ $attributes->only('class')->merge(['class' => 'field']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="checkbox">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))>
        <span>{{ $label }}</span>
    </label>
    @if ($hint)<p class="field-hint">{{ $hint }}</p>@endif
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
