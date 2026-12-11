<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => $evaluation ? __('Exam timetable — :evaluation', ['evaluation' => $evaluation]) : __('Exam timetable')])
<table class="noborder" style="margin-bottom:8px">
    <tr><td><strong>{{ __('Student') }}:</strong> {{ $student->full_name }}</td><td><strong>{{ __('Matricule') }}:</strong> {{ $student->matricule }}</td><td><strong>{{ __('Class') }}:</strong> {{ $enrollment->schoolClass?->name }}</td></tr>
</table>
<table>
    <tr><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Room') }}</th><th style="width:40px">{{ __('Seat') }}</th></tr>
    @foreach($exams as $row)
        @php($session = $row['session'])
        <tr>
            <td>{{ \Illuminate\Support\Str::ucfirst($session->held_on->translatedFormat('l d/m/Y')) }}</td>
            <td>{{ $session->timeRange() }}</td>
            <td><strong>{{ $session->subjects->pluck('name')->join(', ') ?: $session->name }}</strong>@if($session->subjects->isNotEmpty())<br><span class="muted">{{ $session->name }}</span>@endif</td>
            @if($row['allocation'])
                <td><strong>{{ $row['allocation']->room->classroom->name }}</strong>@unless($row['confirmed'])<br><span class="muted">{{ __('to be confirmed') }}</span>@endunless</td>
                <td class="center"><strong>{{ $row['allocation']->seat_number }}</strong></td>
            @else
                <td colspan="2" class="muted">{{ __('Room not assigned yet') }}</td>
            @endif
        </tr>
    @endforeach
</table>
<p class="muted" style="margin-top:10px">{{ __('Be in front of your room 15 minutes before the start, with this timetable and your school card. The room can change from one paper to the next.') }}</p>
@if($exams->contains(fn ($row) => $row['allocation'] && ! $row['confirmed']))
    <p class="muted">{{ __('A room marked "to be confirmed" can still change: check your space again shortly before the exams.') }}</p>
@endif
<p class="muted">{{ __('Printed on :date', ['date' => now()->format('d/m/Y H:i')]) }}</p>
</body></html>
