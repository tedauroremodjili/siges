@extends('layouts.app')
@section('title', $room->session->name.' — '.$room->classroom->name)
@section('subtitle', $room->session->held_on->format('d/m/Y').' · '.$room->session->timeRange().' · '.__('Supervisor').': '.($room->supervisor?->full_name ?? '—'))
@section('actions')
    @can('exams.documents')<a class="btn btn-ghost" href="{{ route('exams.show', $room->session) }}"><x-icon name="arrow-left" size="16" />{{ $room->session->name }}</a>@endcan
    <a class="btn" href="{{ route('exams.room.pdf', [$room, 'list']) }}"><x-icon name="print" size="16" />{{ __('List') }} (PDF)</a>
    <a class="btn" href="{{ route('exams.room.pdf', [$room, 'attendance']) }}"><x-icon name="print" size="16" />{{ __('Signature sheet') }} (PDF)</a>
@endsection
@section('content')
<div class="plan-legend"><span class="small muted">{{ __('Classes in this room') }} :</span>
    @foreach($room->allocations->groupBy('class_id') as $list)<span class="plan-chip cls-{{ $loop->index % 8 }}">{{ $list->first()->schoolClass->name }} : {{ $list->count() }}</span>@endforeach
</div>
<form method="POST" action="{{ route('exams.attendance', $room) }}">@csrf
<x-table :title="__('Students')" icon="users" :count="$room->allocations->count()">
    <x-slot:head><th>{{ __('Seat') }}</th><th>{{ __('Matricule') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th>@foreach(\App\Domain\Examination\Models\ExamAllocation::ATTENDANCE as $s)<th>{{ __('enums.status.'.$s) }}</th>@endforeach</x-slot:head>
    @foreach($room->allocations as $a)
        <tr><td>{{ $a->seat_number }}</td><td class="small">{{ $a->student->matricule }}</td><td>{{ $a->student->full_name }}</td><td>{{ $a->schoolClass->name }}</td>
            @foreach(\App\Domain\Examination\Models\ExamAllocation::ATTENDANCE as $s)
                <td><input type="radio" name="status[{{ $a->id }}]" value="{{ $s }}" @checked($a->attendance_status === $s)></td>
            @endforeach</tr>
    @endforeach
</x-table>
<x-card :title="__('Supervision report')" icon="clipboard">
    <x-field name="supervision_report" type="textarea" :label="__('Supervision report (incidents, remarks)')" :value="$room->supervision_report" />
    <x-form-actions :cancel="auth()->user()->can('exams.documents') ? route('exams.show', $room->session) : null" />
</x-card>
</form>
@endsection
