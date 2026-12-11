@props(['year'])
@php($years = \App\Domain\Academic\Models\AcademicYear::orderByDesc('starts_on')->get())
<form method="GET" class="inline">
    @foreach(request()->except('year_id', 'page') as $k => $v)
        @if(! is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
    @endforeach
    <select name="year_id" onchange="this.form.submit()" style="width:auto">
        @foreach($years as $y)<option value="{{ $y->id }}" @selected($year?->id === $y->id)>{{ $y->name }} @if($y->isActive()) ({{ __('active') }}) @endif</option>@endforeach
    </select>
</form>
