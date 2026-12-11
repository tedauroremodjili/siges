@extends('layouts.app')
@section('title', __('Report cards'))
@section('actions')<x-year-filter :year="$year" />@endsection
@section('content')
<form class="filters"><input type="hidden" name="year_id" value="{{ $year->id }}">
    <span class="filters-icon"><x-icon name="filter" size="16" /></span>
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$class?->id" placeholder="—" />
    <x-select name="period_id" :label="__('Period')" :options="$periods->pluck('name', 'id')->put('annual', __('Annual'))" :value="request('period_id', $period?->id)" />
    <div class="filters-buttons"><button class="btn btn-primary btn-sm"><x-icon name="eye" size="15" />{{ __('Show') }}</button></div>
</form>
@if($class)
    @php($q = ['class_id' => $class->id, 'period_id' => $period?->id ?? 'annual', 'year_id' => $year->id])
    <x-card>
        <div class="flow" style="margin-bottom:12px">@foreach(\App\Domain\Report\Models\ReportCard::FLOW as $f)<span>{{ __('enums.status.'.$f) }} ({{ $cards->where('status', $f)->count() }})</span>@if(! $loop->last) → @endif @endforeach</div>
        <div class="actions">
            @can('reportcards.generate')
                <form method="POST" action="{{ route('report-cards.generate') }}">@csrf @foreach($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <button class="btn btn-primary"><x-icon name="file" size="16" />{{ __('Generate / refresh drafts') }}</button></form>
                <form method="POST" action="{{ route('report-cards.generate') }}">@csrf @foreach($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach<input type="hidden" name="correction" value="1">
                    <button class="btn btn-danger" data-confirm="{{ __('Create a corrected version of published report cards? Previous versions are kept.') }}">{{ __('Corrected version') }}</button></form>
            @endcan
            @foreach([['draft','submitted','reportcards.generate'],['submitted','validated','reportcards.validate'],['validated','approved','reportcards.approve'],['approved','published','reportcards.publish'],['published','archived','reportcards.publish']] as [$from, $to, $perm])
                @can($perm)@if($cards->where('status', $from)->count())
                    <form method="POST" action="{{ route('report-cards.bulk') }}">@csrf @foreach($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}">
                        <button class="btn" data-confirm="{{ __('Are you sure?') }}">{{ __('enums.action.'.$to) }} ({{ $cards->where('status', $from)->count() }})</button></form>
                @endif @endcan
            @endforeach
            @if($cards->isNotEmpty())
                <form method="POST" action="{{ route('report-cards.class-pdf', $q) }}">@csrf<button class="btn"><x-icon name="print" size="16" />{{ __('All report cards') }} (PDF)</button></form>
                <form method="POST" action="{{ route('report-cards.class-pdf', $q + ['validated_only' => 1]) }}">@csrf<button class="btn"><x-icon name="print" size="16" />{{ __('Validated only') }} (PDF)</button></form>
            @endif
        </div>
    </x-card>
    <x-table :title="__('Report cards')" icon="file" :count="$cards->count()">
        <x-slot:head><th>{{ __('Rank') }}</th><th>{{ __('Student') }}</th><th class="num">{{ __('Average') }}</th><th>{{ __('Appreciation') }}</th><th>{{ __('Decision') }}</th><th>{{ __('Version') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($cards as $c)
            <tr><td>{{ $c->rank ? $c->rank.'/'.$c->class_size : '—' }}</td><td>{{ $c->student->full_name }}</td><td class="num">{{ avg_fmt($c->general_average) }}</td>
                <td class="small">{{ $c->appreciation ? __('enums.appreciation.'.$c->appreciation) : '' }}</td><td class="small">{{ $c->decision ? __('enums.decision.'.$c->decision) : '' }}</td>
                <td>v{{ $c->version }}</td><td>{!! status_badge($c->status) !!}</td>
                <x-row-actions><a class="btn btn-sm" href="{{ route('report-cards.show', $c) }}"><x-icon name="eye" size="15" />{{ __('Open') }}</a><a class="btn btn-sm" href="{{ route('report-cards.pdf', $c) }}"><x-icon name="download" size="15" />PDF</a></x-row-actions></tr>
        @empty <x-empty :colspan="8" :message="__('No report card generated yet. Only validated marks are used.')" /> @endforelse
    </x-table>
@endif
@endsection
