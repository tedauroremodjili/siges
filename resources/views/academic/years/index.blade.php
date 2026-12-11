@extends('layouts.app')
@section('title', __('Academic years'))
@section('content')
<x-card :title="__('New academic year')" icon="plus">
    <form method="POST" action="{{ route('academic-years.store') }}" class="inline">@csrf
        <x-field name="name" :label="__('Name')" placeholder="2026-2027" required />
        <x-field name="starts_on" type="date" :label="__('Start date')" required />
        <x-field name="ends_on" type="date" :label="__('End date')" required />
        <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Create') }}</button>
    </form>
</x-card>
<x-table :title="__('Academic years')" icon="calendar" :count="$years->count()">
    <x-slot:head><th>{{ __('Year') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th class="num">{{ __('Periods') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($years as $y)
        <tr><td><strong>{{ $y->name }}</strong></td><td>{{ $y->starts_on->format('d/m/Y') }}</td><td>{{ $y->ends_on->format('d/m/Y') }}</td>
            <td class="num">{{ $y->periods_count }}</td><td>{!! status_badge($y->status) !!}</td>
            <x-row-actions>
                <a class="btn btn-sm" href="{{ route('academic-years.show', $y) }}"><x-icon name="eye" size="14" />{{ __('View') }}</a>
                @if($y->status === 'planned')<form method="POST" action="{{ route('academic-years.activate', $y) }}">@csrf<button class="btn btn-sm btn-primary"><x-icon name="check" size="14" />{{ __('Activate') }}</button></form>@endif
                @if($y->status === 'active')<form method="POST" action="{{ route('academic-years.close', $y) }}">@csrf<button class="btn btn-sm btn-danger" data-confirm="{{ __('Closing a year locks its periods. Continue?') }}"><x-icon name="lock" size="14" />{{ __('Close') }}</button></form>@endif
            </x-row-actions></tr>
    @empty
        <x-empty :colspan="6" :message="__('No academic year yet.')" />
    @endforelse
</x-table>
@endsection
