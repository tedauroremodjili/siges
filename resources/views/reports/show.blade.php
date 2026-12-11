@extends('layouts.app')
@section('title', __('Report card').' — '.$card->student->full_name)
@section('subtitle', $card->schoolClass->name.' · '.$card->academicYear->name.' · '.($card->period?->name ?? __('Annual')).' · v'.$card->version.($card->is_current ? '' : ' ('.__('superseded').')'))
@section('actions')
    {!! status_badge($card->status) !!}
    <a class="btn btn-ghost" href="{{ route('report-cards.index', ['class_id' => $card->class_id, 'period_id' => $card->academic_period_id ?? 'annual', 'year_id' => $card->academic_year_id]) }}"><x-icon name="arrow-left" size="16" />{{ __('Report cards') }}</a>
    <a class="btn" href="{{ route('report-cards.pdf', $card) }}"><x-icon name="download" size="16" />PDF</a>
    @foreach(\App\Domain\Report\Models\ReportCard::TRANSITIONS[$card->status] as $to => $perm)
        @can($perm)<form method="POST" action="{{ route('report-cards.transition', $card) }}">@csrf<input type="hidden" name="to" value="{{ $to }}">
            <button class="btn {{ $to === 'draft' ? 'btn-danger' : 'btn-primary' }}" data-confirm="{{ __('Are you sure?') }}">{{ __('enums.action.'.$to) }}</button></form>@endcan
    @endforeach
@endsection
@section('content')
<div class="stats">
    <x-stat :label="__('General average').' /'.($card->snapshot['scale'] ?? 20)" :value="avg_fmt($card->general_average)" icon="award" tone="blue" />
    <x-stat :label="__('Rank')" :value="($card->rank ?? '—').' / '.$card->class_size" icon="trending" tone="gold" />
    <x-stat :label="__('Class average')" :value="avg_fmt($card->class_average)" icon="chart" tone="teal" />
    <x-stat :label="__('Best / lowest average')" :value="avg_fmt($card->best_average).' · '.avg_fmt($card->lowest_average)" icon="layers" tone="navy" />
</div>
<form method="POST" action="{{ route('report-cards.update', $card) }}">@csrf @method('PUT')
<x-table :title="__('Subjects')" icon="book" :count="$card->details->count()">
    <x-slot:head><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th class="num">{{ __('Coef.') }}</th><th>{{ __('Categories') }}</th><th class="num">{{ __('Average') }}</th><th class="num">{{ __('Points') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Appreciation') }}</th></x-slot:head>
    @foreach($card->details as $d)
        <tr><td>{{ $d->subject_name }}</td><td class="small">{{ $d->teacher_name }}</td><td class="num">{{ $d->coefficient + 0 }}</td>
            <td class="small">@foreach($d->category_averages ?? [] as $c => $v){{ $c }}: {{ avg_fmt($v) }} @endforeach</td>
            <td class="num"><strong>{{ avg_fmt($d->average) }}</strong></td><td class="num">{{ avg_fmt($d->weighted_points) }}</td><td>{{ $d->rank }}</td>
            <td>@if($card->isEditable())<input type="text" name="details[{{ $d->id }}]" value="{{ $d->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$d->appreciation) ? __('enums.appreciation.'.$d->appreciation) : $d->appreciation }}">@else{{ $d->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$d->appreciation) ? __('enums.appreciation.'.$d->appreciation) : $d->appreciation }}@endif</td></tr>
    @endforeach
</x-table>
<x-card :title="__('General appreciation')" icon="edit">
    @php($appr = $card->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$card->appreciation) ? __('enums.appreciation.'.$card->appreciation) : $card->appreciation)
    @if($card->isEditable())
        <div class="form-grid">
            <x-field name="appreciation" :label="__('General appreciation')" :value="$appr" />
            <x-field name="decision" :label="__('Decision')" :value="$card->decision" />
        </div>
        <x-form-actions :cancel="route('report-cards.index', ['class_id' => $card->class_id, 'period_id' => $card->academic_period_id ?? 'annual', 'year_id' => $card->academic_year_id])" />
    @else
        <dl class="kv"><dt>{{ __('General appreciation') }}</dt><dd>{{ $appr ?? '—' }}</dd><dt>{{ __('Decision') }}</dt><dd>{{ $card->decision ? (\Illuminate\Support\Facades\Lang::has('enums.decision.'.$card->decision) ? __('enums.decision.'.$card->decision) : $card->decision) : '—' }}</dd></dl>
    @endif
</x-card>
</form>
<div class="grid g2">
    <div>
    <x-card :title="__('Validation history')" icon="clock">
        @forelse($card->approvals as $a)
            <div class="small">{{ $a->created_at->format('d/m/Y H:i') }} · {{ $a->user?->name }} · {{ __('enums.status.'.$a->from_status) }} → <strong>{{ __('enums.status.'.$a->to_status) }}</strong> {{ $a->comment }}</div>
        @empty <p class="muted">{{ __('None.') }}</p> @endforelse
    </x-card>
    <x-card :title="__('Versions')" icon="layers">
        @foreach($versions as $v)<div class="list-item small"><a href="{{ route('report-cards.show', $v) }}">v{{ $v->version }}</a> {!! status_badge($v->status) !!} {{ $v->is_current ? __('current') : __('superseded') }} · {{ $v->created_at->format('d/m/Y') }}</div>@endforeach
    </x-card>
    </div>
    <x-card :title="__('Frozen snapshot (marks & rules used)')" icon="shield">
        <p class="small muted">{{ __('Generated on') }} {{ \Carbon\Carbon::parse($card->snapshot['generated_at'])->format('d/m/Y H:i') }} · {{ __('Unjustified absence') }}: {{ $card->snapshot['absence_rule'] }} · {{ __('Ranking') }}: {{ $card->snapshot['ranking'] }}</p>
        @foreach($card->snapshot['subjects'] as $s)
            <details><summary>{{ $s['name'] }} — {{ avg_fmt($s['average']) }}</summary>
                <div class="small muted">{{ $s['workflow']['name'] }} @if($s['workflow']['version'])v{{ $s['workflow']['version'] }}@endif: @foreach($s['workflow']['weights'] as $c => $w){{ $c }} {{ $w }}% @endforeach</div>
                <table>@foreach($s['marks'] as $m)<tr><td class="small">{{ $m['assessment'] }}</td><td class="small">{{ $m['category'] }}</td><td class="small num">{{ $m['mark'] ?? '—' }}/{{ $m['max'] }}</td><td class="small">x{{ $m['coefficient'] }}</td><td class="small">{{ $m['status'] ? __('enums.grade_status.'.$m['status']) : '' }}</td></tr>@endforeach</table>
            </details>
        @endforeach
    </x-card>
</div>
@endsection
