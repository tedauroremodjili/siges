@extends('layouts.app')
@section('title', __('End-of-year decisions'))
@section('subtitle', __('Promotion, repetition, transfer or exit — suggested from the annual average, validated by you.'))
@section('actions')<x-year-filter :year="$year" />@endsection
@section('content')
<x-filters :keep="['year_id' => $year->id]">
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$class?->id" placeholder="—" onchange="this.form.submit()" />
</x-filters>
@if($class)
    @unless($nextYear)<div class="alert alert-info">{{ __('Create the next academic year to be able to promote or keep students back.') }}</div>@endunless
    <form method="POST" action="{{ route('promotions.store') }}">@csrf
        <input type="hidden" name="next_year_id" value="{{ $nextYear?->id }}">
        <x-table :title="$class->name" icon="grid" :count="count($rows)">
            <x-slot:head><th>{{ __('Student') }}</th><th class="num">{{ __('Annual average') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Suggestion') }}</th><th>{{ __('Decision') }}</th><th>{{ __('Target class') }} ({{ $nextYear?->name }})</th></x-slot:head>
            @foreach($rows as $row)
                @php($e = $row['enrollment'])
                <tr><td>{{ $e->student->full_name }}</td><td class="num">{{ avg_fmt($row['average']) }}</td><td>{{ $row['rank'] }}</td><td>{{ __('enums.decision.'.$row['suggestion']) }}</td>
                    @if($e->decision)
                        <td colspan="2">{!! status_badge('completed') !!} {{ __('enums.decision.'.$e->decision) }}</td>
                    @else
                        <td><input type="hidden" name="decisions[{{ $e->id }}][average]" value="{{ $row['average'] }}">
                            <select name="decisions[{{ $e->id }}][decision]"><option value="">—</option>
                                @foreach(\App\Domain\Student\Models\Enrollment::DECISIONS as $d)<option value="{{ $d }}" @selected($d === $row['suggestion'])>{{ __('enums.decision.'.$d) }}</option>@endforeach
                            </select></td>
                        <td><select name="decisions[{{ $e->id }}][target_class_id]"><option value="">{{ __('Next class') }}: {{ $class->nextClass?->name ?? '—' }}</option>
                                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></td>
                    @endif
                </tr>
            @endforeach
        </x-table>
        <div class="form-actions">
            <button class="btn btn-primary" data-confirm="{{ __('Record these decisions? Students will be enrolled in the next year.') }}"><x-icon name="check" size="16" />{{ __('Validate decisions') }}</button>
        </div>
    </form>
@endif
@endsection
