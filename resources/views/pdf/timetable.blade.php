<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Timetable')])
<h2>{{ $title }} — {{ $year->name }}</h2>
<table>
    <tr><th style="width:70px">{{ __('Time') }}</th>@foreach($days as $d)<th>{{ day_name($d) }}</th>@endforeach</tr>
    @foreach($slots as $slot)
        <tr><td><strong>{{ $slot }}</strong></td>
            @foreach($days as $d)
                <td>@foreach(($entries[$d] ?? collect())->filter(fn ($e) => substr($e->starts_at,0,5).'-'.substr($e->ends_at,0,5) === $slot) as $e)
                    <strong>{{ $e->subject->name }}</strong><br>
                    @if($view !== 'class'){{ $e->schoolClass->name }}<br>@endif
                    @if($view !== 'teacher' && $e->teacher)<span class="muted">{{ $e->teacher->full_name }}</span><br>@endif
                    @if($view !== 'room' && $e->classroom)<span class="muted">{{ $e->classroom->name }}</span>@endif
                @endforeach</td>
            @endforeach
        </tr>
    @endforeach
</table>
</body></html>
