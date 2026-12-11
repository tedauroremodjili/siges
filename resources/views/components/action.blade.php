@props(['href', 'icon', 'label', 'method' => null, 'confirm' => null, 'danger' => false])
{{-- One icon button inside <x-row-actions>: <x-action :href="route('x.show', $m)" icon="eye" :label="__('View')" />
     With method="DELETE" (or POST/PUT…) it renders a small form; pass :confirm for destructive actions. --}}
@if($method)
    <form method="POST" action="{{ $href }}">@csrf @if(strtoupper($method) !== 'POST') @method($method) @endif
        <button type="submit" {{ $attributes->class(['btn', 'btn-sm', 'btn-danger' => $danger]) }} title="{{ $label }}" aria-label="{{ $label }}" @if($confirm) data-confirm="{{ $confirm }}" @endif><x-icon :name="$icon" size="14" />{{ $label }}</button>
    </form>
@else
    <a {{ $attributes->class(['btn', 'btn-sm']) }} href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}"><x-icon :name="$icon" size="14" />{{ $label }}</a>
@endif
