@extends('layouts.app')
@section('title', __('My exams'))
@section('subtitle', __('Every paper of the evaluation, with your room and your seat.'))
@section('content')
@forelse($children as $c)
    @php($exams = $c['exams']['rows'])
    @php($rooms = $exams->pluck('allocation')->filter()->map(fn ($a) => $a->room->classroom->name)->unique()->values())
    <x-table :title="($children->count() > 1 ? $c['student']->full_name.' · ' : '').($c['exams']['evaluation'] ?: __('Exam timetable'))" icon="calendar" :count="$exams->count()" table-class="no-stack">
        <x-slot:actions>
            @if($rooms->isNotEmpty())<span class="small muted">{{ trans_choice('Your room|Your rooms', $rooms->count()) }} :</span> @foreach($rooms as $r)<span class="badge badge-blue">{{ $r }}</span> @endforeach @endif
            @if($exams->isNotEmpty())<a class="btn btn-sm btn-primary" href="{{ route('portal.exams.pdf', $c['student']) }}" target="_blank" rel="noopener"><x-icon name="print" size="14" />{{ __('Print my exam timetable') }}</a>@endif
        </x-slot:actions>
        <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Exam') }}</th><th>{{ __('Room') }}</th><th class="num">{{ __('Seat') }}</th></x-slot:head>
        @forelse($exams->groupBy(fn ($row) => $row['session']->held_on->toDateString()) as $day => $rows)
            @foreach($rows as $row)
                @php($session = $row['session'])
                <tr @if($row['done']) style="opacity:.6" @endif>
                    @if($loop->first)<td rowspan="{{ $rows->count() }}" class="nowrap" style="vertical-align:top"><strong>{{ \Illuminate\Support\Str::ucfirst($session->held_on->translatedFormat('l j F')) }}</strong>@if($row['done'])<br><span class="badge badge-gray">{{ __('Done') }}</span>@endif</td>@endif
                    <td class="nowrap">{{ $session->timeRange() }}</td>
                    <td><strong>{{ $session->subjects->pluck('name')->join(', ') ?: $session->name }}</strong>@if($session->subjects->isNotEmpty())<br><span class="small muted">{{ $session->name }}</span>@endif</td>
                    @if($row['allocation'])
                        <td><strong>{{ $row['allocation']->room->classroom->name }}</strong>@unless($row['confirmed'])<br><span class="small muted">{{ __('to be confirmed') }}</span>@endunless</td>
                        <td class="num"><strong>{{ $row['allocation']->seat_number }}</strong></td>
                    @else
                        <td colspan="2"><span class="muted small">{{ __('Room not assigned yet') }}</span></td>
                    @endif
                </tr>
            @endforeach
        @empty
            <x-empty :colspan="5" :message="__('No exam planned for your class yet.')" icon="calendar" />
        @endforelse
    </x-table>
@empty
    @include('portal._empty')
@endforelse
@endsection
