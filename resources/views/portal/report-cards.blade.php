@extends('layouts.app')
@section('title', __('Report cards'))
@section('subtitle', __('Report cards published by the school.'))
@section('content')
@forelse($children as $c)
    <x-table :title="$children->count() > 1 ? $c['student']->full_name : __('Report cards')" icon="award" :count="$c['cards']->count()">
        <x-slot:head><th>{{ __('Year') }}</th><th>{{ __('Period') }}</th><th class="num">{{ __('Average') }}</th><th class="num">{{ __('Rank') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($c['cards'] as $card)
            <tr><td>{{ $card->academicYear->name }}</td><td>{{ $card->period?->name ?? __('Annual') }}</td>
                <td class="num"><strong>{{ avg_fmt($card->general_average) }}</strong></td><td class="num">{{ $card->rank }}/{{ $card->class_size }}</td>
                <td>{!! status_badge($card->status) !!}</td>
                <x-row-actions><a class="btn btn-sm" href="{{ route('portal.report-card', $card) }}"><x-icon name="download" size="14" />PDF</a></x-row-actions></tr>
        @empty <x-empty :colspan="6" :message="__('No published report card yet.')" icon="award" /> @endforelse
    </x-table>
@empty
    @include('portal._empty')
@endforelse
@endsection
