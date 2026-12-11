<html><head>@include('pdf._head')
<style>
    .slip { border: 1px dashed #777; padding: 8px 10px; height: 128px; vertical-align: top; width: 50%; }
    .slip h3 { margin: 0 0 4px; font-size: 11px; }
    .code { font-family: DejaVu Sans Mono, monospace; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
    .grid td { border: 0; padding: 4px; }
</style></head><body>
@include('pdf._header', ['title' => __('Student access slips').' — '.$class->name])
<p class="muted">{{ __('Cut along the dotted lines and give each student his slip. The student signs in with the matricule alone, on the "Student" tab of the login page.') }}</p>
<table class="grid">
@foreach(collect($slips)->chunk(2) as $pair)
    <tr>
    @foreach($pair as $slip)
        <td><div class="slip">
            <h3>{{ $school->name }} — {{ __('Student space') }}</h3>
            <div><strong>{{ $slip['student']->full_name }}</strong> · {{ $class->name }} · {{ $year->name }}</div>
            <table class="noborder" style="margin-top:6px">
                <tr><td style="width:42%">{{ __('Matricule') }}</td><td class="code">{{ $slip['student']->matricule }}</td></tr>
            </table>
            <div class="muted" style="margin-top:6px;font-size:8.5px">{{ __('Sign in at :url, "Student" tab.', ['url' => $url]) }}</div>
        </div></td>
    @endforeach
    @if($pair->count() === 1)<td></td>@endif
    </tr>
@endforeach
</table>
</body></html>
