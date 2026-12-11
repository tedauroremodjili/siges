@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'required' => false, 'hint' => null])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
@php($current = (string) old($key, $value))
<div class="field">
    @if($label)<label for="f-{{ $key }}">{{ $label }}@if($required) *@endif</label>@endif
    <select name="{{ $name }}" id="f-{{ $key }}" {{ $attributes }} @required($required)>
        @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $k => $v)
            <option value="{{ $k }}" @selected($current !== '' && $current === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($key)<div class="err">{{ $message }}</div>@enderror
</div>
