@extends('layouts.app')
@section('title', __('Take attendance'))
@section('actions')
    @can('attendance.view')<a class="btn btn-ghost" href="{{ route('attendance.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Attendance') }}</a>@endcan
@endsection
@section('content')
<form class="filters">
    <span class="filters-icon"><x-icon name="calendar" size="16" /></span>
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$class?->id" placeholder="—" />
    <x-field name="date" type="date" :label="__('Date')" :value="$date->toDateString()" />
    <x-field name="slot" :label="__('Slot')" :value="$slot" />
    <div class="filters-buttons"><button class="btn btn-primary btn-sm"><x-icon name="arrow-right" size="15" />{{ __('Open') }}</button></div>
</form>
@if($class)
<form method="POST" action="{{ route('attendance.store') }}">@csrf
    <input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="taken_on" value="{{ $date->toDateString() }}"><input type="hidden" name="slot" value="{{ $slot }}">
    <x-table :title="$class->name.' · '.$date->format('d/m/Y').($slot ? ' · '.$slot : '')" icon="check" :count="$enrollments->count()">
        <x-slot:head><th>{{ __('Student') }}</th>@foreach(\App\Domain\Attendance\Models\AttendanceRecord::STATUSES as $st)<th>{{ __('enums.status.'.$st) }}</th>@endforeach<th>{{ __('Note') }}</th></x-slot:head>
        @foreach($enrollments as $e)
            @php($cur = $existing->get($e->student_id)?->status ?? 'present')
            <tr><td>{{ $e->student->full_name }}</td>
                @foreach(\App\Domain\Attendance\Models\AttendanceRecord::STATUSES as $st)<td><input type="radio" name="records[{{ $e->student_id }}][status]" value="{{ $st }}" @checked($cur === $st)></td>@endforeach
                <td><input type="text" name="records[{{ $e->student_id }}][note]" value="{{ $existing->get($e->student_id)?->note }}"></td></tr>
        @endforeach
    </x-table>
    <x-form-actions :cancel="auth()->user()->can('attendance.view') ? route('attendance.index') : null" />
</form>
@endif
@endsection
