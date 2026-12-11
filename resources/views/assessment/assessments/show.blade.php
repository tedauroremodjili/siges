@extends('layouts.app')
@section('title', $assessment->title)
@section('subtitle', $assessment->category->name.' · '.$assessment->schoolClass->name.' · '.$assessment->subject->name.' · '.$assessment->period->name.' · '.__('out of').' '.($assessment->max_mark + 0).' · '.__('coef.').' '.($assessment->coefficient + 0))
@section('actions')
    {!! status_badge($assessment->status->value) !!}
    <a class="btn btn-ghost" href="{{ route('assessments.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Assessments & marks') }}</a>
    @if($canEdit && $assessment->status->isEditable())<a class="btn" href="{{ route('assessments.edit', $assessment) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endif
    @foreach($assessment->status->transitions() as $to => $perm)
        @if($to !== 'submitted')
            @can($perm)<form method="POST" action="{{ route('assessments.transition', $assessment) }}">@csrf<input type="hidden" name="status" value="{{ $to }}">
                <button class="btn {{ $to === 'draft' ? 'btn-danger' : 'btn-primary' }}" data-confirm="{{ __('Are you sure?') }}">@if($to !== 'draft')<x-icon name="check" size="16" />@endif{{ __('enums.action.'.$to) }}</button></form>@endcan
        @endif
    @endforeach
@endsection
@section('content')
<x-card>
    <div class="flow">
        @foreach(\App\Domain\Assessment\Enums\AssessmentStatus::cases() as $s)<span class="{{ $assessment->status === $s ? 'on' : '' }}">{{ __('enums.status.'.$s->value) }}</span>@if(! $loop->last) → @endif @endforeach
    </div>
</x-card>
@php($editable = $canEdit && ($assessment->status->isEditable() || auth()->user()->can('grades.validate')))
<form method="POST" action="{{ route('assessments.grades', $assessment) }}">@csrf
<x-table :title="__('Marks')" icon="edit" :count="$participants->count()">
    <x-slot:head><th>#</th><th>{{ __('Matricule') }}</th><th>{{ __('Student') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Mark') }} /{{ $assessment->max_mark + 0 }}</th><th class="num">%</th><th>{{ __('Comment') }}</th><th>{{ __('History') }}</th></x-slot:head>
    @forelse($participants as $i => $e)
        @php($g = $grades->get($e->student_id))
        <tr>
            <td>{{ $i + 1 }}</td><td class="small">{{ $e->student->matricule }}</td><td>{{ $e->student->full_name }}</td>
            @if($editable)
                <td><select name="grades[{{ $e->student_id }}][status]" style="width:auto">
                    @foreach($statuses as $st)<option value="{{ $st->value }}" @selected(($g?->status ?? \App\Domain\Assessment\Enums\GradeStatus::Pending) === $st)>{{ $st->label() }}</option>@endforeach
                </select></td>
                <td class="num"><input type="text" inputmode="decimal" class="mark-input" name="grades[{{ $e->student_id }}][mark]" value="{{ $g?->mark !== null ? $g->mark + 0 : '' }}"></td>
                <td class="num small">{{ $g?->percentage !== null ? $g->percentage + 0 : '' }}</td>
                <td><input type="text" name="grades[{{ $e->student_id }}][comment]" value="{{ $g?->comment }}"></td>
            @else
                <td>{{ $g?->status?->label() ?? __('enums.grade_status.pending') }}</td><td class="num"><strong>{{ $g?->mark !== null ? $g->mark + 0 : '—' }}</strong></td>
                <td class="num small">{{ $g?->percentage !== null ? $g->percentage + 0 : '' }}</td><td class="small">{{ $g?->comment }}</td>
            @endif
            <td class="small">@if($g && $g->histories->isNotEmpty())
                <details><summary>{{ $g->histories->count() }}</summary>
                    @foreach($g->histories as $h)<div>{{ $h->created_at->format('d/m H:i') }} · {{ $h->author?->name }}: {{ $h->old_mark ?? $h->old_status }} → {{ $h->new_mark ?? $h->new_status }} @if($h->reason)<em>({{ $h->reason }})</em>@endif</div>@endforeach
                </details>@endif</td>
        </tr>
    @empty <x-empty :colspan="8" :message="__('No student is enrolled in this class.')" icon="users" />
    @endforelse
    @if($editable && $participants->isNotEmpty())
    <x-slot:footer>
        <div class="inline">
            @unless($assessment->status->isEditable())
                <x-field name="reason" :label="__('Reason for the correction')" required style="width:320px" />
            @endunless
            <button class="btn"><x-icon name="save" size="16" />{{ __('Save draft') }}</button>
            @if($assessment->status->isEditable())
                <button class="btn btn-primary" name="submit" value="1" data-confirm="{{ __('Submit the marks for validation? They will be locked.') }}"><x-icon name="check" size="16" />{{ __('Submit for validation') }}</button>
            @endif
        </div>
    </x-slot:footer>
    @endif
</x-table>
</form>
@endsection
