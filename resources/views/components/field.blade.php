@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
<div class="field">
    @if($label)<label for="f-{{ $key }}">{{ $label }}@if($required) *@endif</label>@endif
    @if($type === 'textarea')
        <textarea name="{{ $name }}" id="f-{{ $key }}" {{ $attributes }} @required($required)>{{ old($key, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="f-{{ $key }}" value="{{ $type === 'password' || $type === 'file' ? '' : old($key, $value) }}" {{ $attributes }} @required($required)>
    @endif
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($key)<div class="err">{{ $message }}</div>@enderror
</div>
