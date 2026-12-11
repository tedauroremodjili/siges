@extends('layouts.app')
@section('title', __('Results & rankings'))
@section('actions')
    <x-year-filter :year="$year" />
    @if($results)<a class="btn" href="{{ route('results.export', request()->query()) }}"><x-icon name="download" size="16" />{{ __('Export Excel') }}</a> <a class="btn" href="{{ route('results.export', request()->query() + ['format' => 'csv']) }}"><x-icon name="download" size="16" />CSV</a>@endif
@endsection
@section('content')
<form class="filters"><input type="hidden" name="year_id" value="{{ $year->id }}">
    <span class="filters-icon"><x-icon name="filter" size="16" /></span>
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="request('class_id')" placeholder="—" />
    <x-select name="period_id" :label="__('Period')" :options="$periods->pluck('name', 'id')->put('annual', __('Annual'))" :value="request('period_id', $periods->first()?->id)" />
    <label class="check"><input type="checkbox" name="provisional" value="1" @checked(request()->boolean('provisional'))> {{ __('Include marks not yet validated (provisional)') }}</label>
    <div class="filters-buttons"><button class="btn btn-primary btn-sm"><x-icon name="chart" size="15" />{{ __('Compute') }}</button></div>
</form>
@if($results)
    @php($s = $results['stats'])
    <div class="stats">
        <x-stat :label="__('Class average').' /'.($results['scale'] + 0)" :value="avg_fmt($s['class_average'])" icon="chart" tone="blue" />
        <x-stat :label="__('Best / lowest average')" :value="avg_fmt($s['best']).' · '.avg_fmt($s['lowest'])" icon="trending" tone="teal" />
        <x-stat :label="__('Pass rate').' (≥ '.($results['pass_mark'] + 0).')'" :value="$s['pass_rate'] !== null ? $s['pass_rate'].' %' : '—'" icon="award" tone="gold" />
        <x-stat :label="__('Assessments counted')" :value="$results['assessment_count']" icon="edit" tone="navy" />
    </div>
    <x-card>
    <details><summary>{{ __('Calculation rules applied') }}</summary>
        <ul class="small">
            <li>{{ __('Unjustified absence') }}: {{ $results['absence_rule'] === 'zero' ? __('Counted as zero') : __('Not counted in the average') }}; {{ __('justified absences and exemptions are never counted.') }}</li>
            <li>{{ __('Ranking') }}: {{ $results['ranking'] }}</li>
            @foreach($results['subjects'] as $sub)
                <li>{{ $sub['name'] }} (coef. {{ $sub['coefficient'] + 0 }}): {{ $sub['rules']['name'] }} @if($sub['rules']['version'])v{{ $sub['rules']['version'] }}@endif —
                    @foreach($sub['rules']['categories'] as $code => $w){{ $code }} {{ $w + 0 }}%@if(! $loop->last), @endif @endforeach</li>
            @endforeach
        </ul>
    </details>
    </x-card>
    <x-table :title="__('Results & rankings')" icon="award" :count="count($results['students'])">
        <x-slot:head><th>{{ __('Rank') }}</th><th>{{ __('Student') }}</th>
            @foreach($results['subjects'] as $sub)<th class="num" title="{{ $sub['name'] }}">{{ $sub['code'] }}<br><span class="small">x{{ $sub['coefficient'] + 0 }}</span></th>@endforeach
            <th class="num">{{ __('Average') }}</th>
            @foreach($results['units'] as $u)<th class="num" title="{{ $u['name'] }}">{{ $u['code'] }}<br><span class="small">{{ $u['credits'] + 0 }} ECTS</span></th>@endforeach
            @if($results['units'])<th class="num">{{ __('Credits') }}</th>@endif</x-slot:head>
        @foreach(collect($results['students'])->sortBy(fn ($r) => $r['rank'] ?? PHP_INT_MAX) as $row)
            <tr><td>{{ $row['rank'] ?? '—' }}</td><td>{{ $row['student']->full_name }}</td>
                @foreach($results['subjects'] as $sid => $sub)
                    @php($cell = $row['subjects'][$sid])
                    <td class="num" title="@foreach($cell['categories'] as $c => $v){{ $c }}: {{ avg_fmt($v) }} @endforeach">{{ avg_fmt($cell['average']) }}<br><span class="small muted">{{ $cell['rank'] ? '#'.$cell['rank'] : '' }}</span></td>
                @endforeach
                <td class="num"><strong style="color:{{ $row['general'] !== null && $row['general'] < $results['pass_mark'] ? 'var(--red)' : 'inherit' }}">{{ avg_fmt($row['general']) }}</strong></td>
                @foreach($results['units'] as $uid => $u)@php($ue = $row['units'][$uid])<td class="num">{{ avg_fmt($ue['average']) }}<br><span class="small">{{ __('enums.ue_result.'.$ue['result']) }}</span></td>@endforeach
                @if($results['units'])<td class="num"><strong>{{ $row['credits_earned'] + 0 }}</strong> / {{ $row['credits_total'] + 0 }}</td>@endif</tr>
        @endforeach
        <tr><th colspan="2">{{ __('Class average') }}</th>@foreach($results['subjects'] as $sub)<th class="num">{{ avg_fmt($sub['stats']['class_average']) }}</th>@endforeach<th class="num">{{ avg_fmt($s['class_average']) }}</th></tr>
    </x-table>
@endif
@endsection
