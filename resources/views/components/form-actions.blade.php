@props(['cancel' => null, 'label' => null])
{{-- Standard footer of every create/edit form: Save (+ Cancel). Extra buttons go in the slot. --}}
<div {{ $attributes->class(['form-actions']) }}>
    <button class="btn btn-primary"><x-icon name="save" size="16" />{{ $label ?? __('Save') }}</button>
    @if($cancel)<a class="btn btn-ghost" href="{{ $cancel }}">{{ __('Cancel') }}</a>@endif
    {{ $slot }}
</div>
