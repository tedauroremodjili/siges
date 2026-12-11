<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Absentees list')])
@include('pdf._exam_info')
@php($absents = $exam->rooms->flatMap(fn ($r) => $r->allocations->whereIn('attendance_status', ['absent', 'authorized_absence'])->map(fn ($a) => [$a, $r])))
<table>
    <tr><th>{{ __('Matricule') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th><th>{{ __('Room') }}</th><th>{{ __('Status') }}</th></tr>
    @forelse($absents as [$a, $r])
        <tr><td>{{ $a->student->matricule }}</td><td>{{ $a->student->full_name }}</td><td>{{ $a->schoolClass->name }}</td><td>{{ $r->classroom->name }}</td><td>{{ __('enums.status.'.$a->attendance_status) }}</td></tr>
    @empty <tr><td colspan="5" class="center">{{ __('No absentee recorded.') }}</td></tr> @endforelse
</table>
</body></html>
