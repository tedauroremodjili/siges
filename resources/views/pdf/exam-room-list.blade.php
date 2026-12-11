<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Room list')])
@include('pdf._exam_info')
<table>
    <tr><th style="width:30px">{{ __('Seat') }}</th><th>{{ __('Matricule') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class of origin') }}</th></tr>
    @foreach($room->allocations as $a)
        <tr><td class="center">{{ $a->seat_number }}</td><td>{{ $a->student->matricule }}</td><td>{{ $a->student->full_name }}</td><td>{{ $a->schoolClass->name }}</td></tr>
    @endforeach
</table>
</body></html>
