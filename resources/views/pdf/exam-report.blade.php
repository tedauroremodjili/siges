<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Supervision report')])
@include('pdf._exam_info')
<table>
    <tr><th>{{ __('Room') }}</th><th>{{ __('Supervisor') }}</th><th>{{ __('Expected') }}</th><th>{{ __('Present') }}</th><th>{{ __('Late') }}</th><th>{{ __('Absent') }}</th><th>{{ __('Authorized absence') }}</th><th>{{ __('Not recorded') }}</th></tr>
    @foreach($exam->rooms as $r)
        <tr><td>{{ $r->classroom->name }}</td><td>{{ $r->supervisor?->full_name }}</td><td class="center">{{ $r->allocations->count() }}</td>
            @foreach(['present', 'late', 'absent', 'authorized_absence'] as $s)<td class="center">{{ $r->allocations->where('attendance_status', $s)->count() }}</td>@endforeach
            <td class="center">{{ $r->allocations->whereNull('attendance_status')->count() }}</td></tr>
    @endforeach
</table>
@foreach($exam->rooms as $r)
    @if($r->supervision_report)<h2>{{ $r->classroom->name }}</h2><div class="box">{!! nl2br(e($r->supervision_report)) !!}</div>@endif
@endforeach
<table style="margin-top:30px" class="noborder"><tr><td style="width:50%"></td><td class="center"><strong>{{ __('Examination officer') }}</strong><br><br><br>____________________</td></tr></table>
</body></html>
