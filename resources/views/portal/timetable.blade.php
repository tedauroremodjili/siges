@extends('layouts.app')
@section('title', __('Timetable'))
@section('subtitle', __('Lessons of the week for your class.'))
@section('content')
@forelse($children as $c)
    <x-table :title="($children->count() > 1 ? $c['student']->full_name.' · ' : '').($c['enrollment']?->schoolClass?->name ?? __('Timetable'))" icon="clock" table-class="no-stack">
        <x-slot:head><th>{{ __('Time') }}</th>@foreach($c['days'] as $d)<th @if($d === now()->dayOfWeekIso) style="color:var(--teal)" @endif>{{ day_name($d) }}</th>@endforeach</x-slot:head>
        @forelse($c['slots'] as $slot)
            <tr>
                <td class="nowrap"><strong>{{ $slot }}</strong></td>
                @foreach($c['days'] as $d)
                    @php($e = $c['grid'][$slot][$d] ?? null)
                    <td>@if($e)<strong>{{ $e->subject->name }}</strong>@if($e->classroom || $e->teacher)<br><span class="small muted">{{ collect([$e->classroom?->name, $e->teacher?->full_name])->filter()->join(' · ') }}</span>@endif @endif</td>
                @endforeach
            </tr>
        @empty
            <x-empty :colspan="2" :message="__('Not published yet.')" icon="clock" />
        @endforelse
    </x-table>
@empty
    @include('portal._empty')
@endforelse
@endsection
