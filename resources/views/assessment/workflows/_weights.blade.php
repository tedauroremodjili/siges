{{-- Share of each category of marks in the average: a stacked bar and its legend. Needs $workflow (steps.category loaded). --}}
@php($tones = ['var(--navy)', 'var(--blue)', 'var(--teal)', '#5B7A99', '#8FA7C0', '#B9C8D8'])
<div class="weights">
    <div class="weights-bar" role="img" aria-label="{{ $workflow->chain() }}">
        @foreach($workflow->steps as $i => $s)
            <span style="width:{{ $s->weight }}%;background:{{ $tones[$i % count($tones)] }}" title="{{ $s->category->label() }} · {{ \App\Domain\Assessment\Models\AssessmentWorkflow::percent($s->weight) }}"></span>
        @endforeach
    </div>
    <ul class="weights-legend">
        @foreach($workflow->steps as $i => $s)
            <li><i style="background:{{ $tones[$i % count($tones)] }}"></i>{{ $s->category->label() }} <strong>{{ \App\Domain\Assessment\Models\AssessmentWorkflow::percent($s->weight) }}</strong></li>
        @endforeach
    </ul>
</div>
