<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Attendance & signature sheet')])
@include('pdf._exam_info')
<table>
    <tr>
        <th style="width:24px">{{ __('Seat') }}</th><th style="width:85px">{{ __('Matricule') }}</th><th>{{ __('Full name') }}</th><th style="width:60px">{{ __('Class of origin') }}</th>
        <th style="width:50px">{{ __('Present') }}</th><th style="width:95px">{{ __('Signature (start)') }}</th><th style="width:95px">{{ __('Signature (end)') }}</th>
    </tr>
    @foreach($room->allocations as $a)
        <tr class="sig"><td class="center">{{ $a->seat_number }}</td><td>{{ $a->student->matricule }}</td><td>{{ $a->student->full_name }}</td><td>{{ $a->schoolClass->name }}</td><td></td><td></td><td></td></tr>
    @endforeach
</table>
<table style="margin-top:14px">
    <tr><td style="width:33%"><strong>{{ __('Present') }}:</strong> ______</td><td style="width:33%"><strong>{{ __('Absent') }}:</strong> ______</td><td><strong>{{ __('Late') }}:</strong> ______</td></tr>
    <tr><td colspan="2" style="height:60px;vertical-align:top"><strong>{{ __('Remarks / incidents') }}:</strong></td>
        <td style="vertical-align:top"><strong>{{ __('Supervisor signature') }}</strong><br>{{ $room->supervisor?->full_name }}</td></tr>
</table>
</body></html>
