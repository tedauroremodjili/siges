<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('General allocation list')])
@include('pdf._exam_info')
<table>
    <tr><th>{{ __('Matricule') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th><th>{{ __('Room') }}</th><th>{{ __('Seat') }}</th></tr>
    @foreach($exam->rooms->flatMap(fn ($r) => $r->allocations->map(fn ($a) => [$a, $r]))->sortBy(fn ($x) => $x[0]->student->last_name.' '.$x[0]->student->first_name) as [$a, $r])
        <tr><td>{{ $a->student->matricule }}</td><td>{{ $a->student->full_name }}</td><td>{{ $a->schoolClass->name }}</td><td>{{ $r->classroom->name }}</td><td class="center">{{ $a->seat_number }}</td></tr>
    @endforeach
</table>
</body></html>
