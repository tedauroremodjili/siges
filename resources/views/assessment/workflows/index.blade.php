@extends('layouts.app')
@section('title', __('Average calculation'))
@section('subtitle', __('How the average of a subject is computed for each period, from the different kinds of marks.'))
@section('actions')<a href="{{ route('workflows.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New rule') }}</a>@endsection
@section('content')
<x-card :title="__('How it works')" icon="flow">
    <ol class="explain">
        <li><strong>{{ __('Teachers enter marks by kind') }}</strong><span class="small muted">{{ __('Each mark belongs to a kind of evaluation: homework, test, exam… (see "Evaluation categories").') }}</span></li>
        <li><strong>{{ __('Each kind counts for a share') }}</strong><span class="small muted">{{ __('The rule gives each kind a percentage; together they make 100 %.') }}</span></li>
        <li><strong>{{ __('The most precise rule applies') }}</strong><span class="small muted">{{ __('A rule for a subject beats one for a class, then a level, then a year, then the whole school.') }}</span></li>
    </ol>
    @if($example = $workflows->firstWhere('is_active', true))
        @php($marks = [14, 12, 10, 15, 11, 13])
        @php($total = $example->steps->values()->reduce(fn ($t, $s, $i) => $t + $marks[$i % 6] * $s->weight / 100, 0))
        <p class="example">{{ __('Example') }} — {{ __($example->name) }} :
            @foreach($example->steps->values() as $i => $s){{ $s->category->label() }} {{ $marks[$i % 6] }}/20 × {{ \App\Domain\Assessment\Models\AssessmentWorkflow::percent($s->weight) }}@unless($loop->last) + @endunless @endforeach
            = <strong>{{ number_format($total, 2, ',', ' ') }}/20</strong></p>
    @endif
</x-card>

<x-table :title="__('Calculation rules')" icon="layers" :count="$workflows->count()">
    <x-slot:head><th>{{ __('Rule') }}</th><th>{{ __('Applies to') }}</th><th>{{ __('Share of each kind of mark') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($workflows as $w)
        <tr @unless($w->is_active) class="muted" @endunless>
            <td><strong>{{ __($w->name) }}</strong><br><span class="small muted">{{ __('Version :v', ['v' => $w->version]) }}</span></td>
            <td>{{ $w->audience() }}</td>
            <td>@include('assessment.workflows._weights', ['workflow' => $w])</td>
            <td>{!! status_badge($w->is_active ? 'active' : 'archived') !!}</td>
            <x-row-actions><x-action :href="route('workflows.show', $w)" icon="eye" :label="__('View')" />@if($w->is_active)<a class="btn btn-sm" href="{{ route('workflows.edit', $w) }}"><x-icon name="edit" size="15" />{{ __('Edit') }}</a>@endif</x-row-actions></tr>
    @empty <x-empty :colspan="5" :message="__('No rule yet: the default weight of each evaluation category is used.')" /> @endforelse
</x-table>
@endsection
