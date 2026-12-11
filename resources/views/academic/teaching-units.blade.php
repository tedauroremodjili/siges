@extends('layouts.app')
@section('title', __('Teaching units & credits'))
@section('subtitle', __('Higher education: subjects are grouped into teaching units (UE) carrying ECTS credits.'))
@section('content')
@unless($enabled)
    <div class="alert alert-info">{{ __('The credit system is disabled for this school: enable it in the school settings to use teaching units in results and report cards.') }}</div>
@endunless
<x-filters>
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$class?->id" onchange="this.form.submit()" />
    <span class="muted small" style="align-self:center">{{ __('Academic year') }} {{ $year->name }}</span>
</x-filters>
@if($class)
<div class="grid g2">
    <x-table :title="__('Teaching units of :class', ['class' => $class->name])" icon="layers" :count="$units->count()">
        <x-slot:head><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th class="num">{{ __('Credits') }}</th><th>{{ __('Period') }}</th><th>{{ __('Subjects') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($units as $u)
            <tr><td><strong>{{ $u->code }}</strong></td><td>{{ $u->name }}
                    @if($u->pass_mark !== null || $u->eliminatory_mark !== null)<br><span class="muted small">{{ __('Pass mark') }} {{ $u->pass_mark ?? '—' }} · {{ __('Eliminatory mark') }} {{ $u->eliminatory_mark ?? '—' }}</span>@endif</td>
                <td class="num">{{ $u->credits + 0 }}</td><td>{{ $u->period?->name ?? __('Whole year') }}</td>
                <td class="small">{{ $u->classSubjects->map(fn ($cs) => $cs->subject->code.' (x'.($cs->coefficient + 0).')')->join(', ') ?: '—' }}</td>
                <x-row-actions><form method="POST" action="{{ route('teaching-units.destroy', $u) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" /></button></form></x-row-actions></tr>
        @empty
            <x-empty :colspan="6" :message="__('No teaching unit yet.')" />
        @endforelse
        @if($units->isNotEmpty())<tr><th colspan="2" class="right">{{ __('Total') }}</th><th class="num">{{ $units->sum('credits') + 0 }}</th><th colspan="3"></th></tr>@endif
        <x-slot:footer>
            <form method="POST" action="{{ route('teaching-units.store') }}">@csrf
                <input type="hidden" name="class_id" value="{{ $class->id }}">
                <div class="form-grid">
                    <x-field name="code" :label="__('Code')" placeholder="UE1" required />
                    <x-field name="name" :label="__('Name')" required />
                    <x-field name="credits" type="number" step="0.5" :label="__('ECTS credits')" required />
                    <x-select name="academic_period_id" :label="__('Semester')" :options="['' => __('Whole year')] + $periods->pluck('name', 'id')->all()" />
                    <x-field name="pass_mark" type="number" step="0.01" :label="__('Pass mark (empty = school pass mark)')" />
                    <x-field name="eliminatory_mark" type="number" step="0.01" :label="__('Eliminatory mark (optional)')" />
                </div>
                <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add teaching unit') }}</button>
            </form>
        </x-slot:footer>
    </x-table>
    <x-card :title="__('Subjects of the class')" icon="book">
        @if($classSubjects->isEmpty())
            <p class="muted">{{ __('No subject is configured for this class and year.') }}</p>
        @else
        <form method="POST" action="{{ route('teaching-units.assign') }}">@csrf
            <div class="table-wrap"><table>
                <thead><tr><th>{{ __('Subject') }}</th><th class="num">{{ __('Coef.') }}</th><th>{{ __('Teaching unit') }}</th></tr></thead>
                <tbody>
                @foreach($classSubjects as $cs)
                    <tr><td>{{ $cs->subject->name }}</td><td class="num">{{ $cs->coefficient + 0 }}</td>
                        <td><select name="units[{{ $cs->id }}]"><option value="">—</option>
                            @foreach($units as $u)<option value="{{ $u->id }}" @selected($cs->teaching_unit_id === $u->id)>{{ $u->code }} — {{ $u->name }}</option>@endforeach
                        </select></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <x-form-actions />
        </form>
        @endif
    </x-card>
</div>
@endif
@endsection
