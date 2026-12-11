@extends('layouts.app')
@section('title', __($workflow->name))
@section('subtitle', __('Applies to: :who', ['who' => $workflow->audience()]))
@section('actions')
    <a class="btn btn-ghost" href="{{ route('workflows.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Average calculation') }}</a>
    @if($workflow->is_active)<a class="btn" href="{{ route('workflows.edit', $workflow) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endif
    <form method="POST" action="{{ route('workflows.deactivate', $workflow) }}">@csrf<button class="btn {{ $workflow->is_active ? 'btn-danger' : '' }}" data-confirm="{{ $workflow->is_active ? __('Deactivate this rule? The next more general rule will apply instead.') : __('Reactivate this rule?') }}">{{ $workflow->is_active ? __('Deactivate') : __('Reactivate') }}</button></form>
@endsection
@section('content')
<x-card :title="__('Share of each kind of mark')" icon="flow">
    @include('assessment.workflows._weights', ['workflow' => $workflow])
    <p class="small muted" style="margin:12px 0 0">{{ __('The average of the period is the sum of the average of each kind of mark multiplied by its share.') }}
        @unless($workflow->is_active) <strong>{{ __('This version is no longer used.') }}</strong>@endunless</p>
</x-card>
<x-table :title="__('Version history')" icon="clock" :count="$versions->count()">
    <x-slot:head><th>{{ __('Version') }}</th><th>{{ __('Share of each kind of mark') }}</th><th>{{ __('Created') }}</th><th>{{ __('Status') }}</th></x-slot:head>
    @foreach($versions as $v)
        <tr><td><a href="{{ route('workflows.show', $v) }}">{{ __('Version :v', ['v' => $v->version]) }}</a></td><td class="small">{{ $v->chain() }}</td><td class="small">{{ $v->created_at->format('d/m/Y H:i') }}</td><td>{!! status_badge($v->is_active ? 'active' : 'archived') !!}</td></tr>
    @endforeach
    <x-slot:footer><p class="small muted" style="margin:0">{{ __('Each change creates a new version; averages already computed keep the version they used.') }}</p></x-slot:footer>
</x-table>
@endsection
