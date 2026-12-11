<table class="noborder" style="margin-bottom:6px">
    <tr><td><strong>{{ __('Exam') }}:</strong> {{ $exam->name }}</td><td><strong>{{ __('Date') }}:</strong> {{ $exam->held_on->format('d/m/Y') }}</td><td><strong>{{ __('Time') }}:</strong> {{ $exam->timeRange() }}</td></tr>
    @isset($room)<tr><td><strong>{{ __('Room') }}:</strong> {{ $room->classroom->name }}</td><td><strong>{{ __('Supervisor') }}:</strong> {{ $room->supervisor?->full_name ?? '' }}</td><td><strong>{{ __('Students') }}:</strong> {{ $room->allocations->count() }} / {{ $room->capacity }}</td></tr>@endisset
    @if($exam->subjects->isNotEmpty())<tr><td colspan="3"><strong>{{ __('Subjects') }}:</strong> {{ $exam->subjects->pluck('name')->join(', ') }}</td></tr>@endif
</table>
