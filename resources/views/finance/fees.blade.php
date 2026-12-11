@extends('layouts.app')
@section('title', __('School fees'))
@section('actions')
    <x-year-filter :year="$year" />
    <form method="POST" action="{{ route('invoices.generate') }}">@csrf<input type="hidden" name="year_id" value="{{ $year->id }}">
        <button class="btn btn-primary" data-confirm="{{ __('Create or complete the invoices of every enrolled student?') }}"><x-icon name="file" size="16" />{{ __('Generate invoices') }}</button></form>
@endsection
@section('content')
<div class="grid g2">
    <x-table :title="__('Fee types')" icon="tag" :count="$types->count()">
        <x-slot:head><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th></x-slot:head>
        @foreach($types as $t)<tr><td><code>{{ $t->code }}</code></td><td>{{ $t->name }}</td></tr>@endforeach
        <x-slot:footer>
            <form method="POST" action="{{ route('fees.types.store') }}" class="inline">@csrf
                <x-field name="name" :label="__('Name')" :placeholder="__('Registration fee, Tuition, Exam fee...')" required />
                <x-field name="code" :label="__('Code')" required />
                <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
            </form>
        </x-slot:footer>
    </x-table>
    <x-table :title="__('Amounts for').' '.$year->name" icon="wallet" :count="$structures->count()">
        <x-slot:head><th>{{ __('Fee') }}</th><th>{{ __('Class') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Due date') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @foreach($structures as $s)
            <tr><td>{{ $s->feeType->name }}</td><td>{{ $s->schoolClass?->name ?? __('All classes') }}</td><td class="num">{{ money($s->amount) }}</td><td>{{ $s->due_on?->format('d/m/Y') }}</td>
                <x-row-actions><form method="POST" action="{{ route('fees.structures.destroy', $s) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" size="14" /></button></form></x-row-actions></tr>
        @endforeach
        <x-slot:footer>
            <form method="POST" action="{{ route('fees.structures.store') }}">@csrf
                <input type="hidden" name="year_id" value="{{ $year->id }}">
                <div class="form-grid">
                    <x-select name="fee_type_id" :label="__('Fee')" :options="$types->pluck('name', 'id')" required />
                    <x-select name="class_id" :label="__('Class')" :placeholder="__('All classes')" :options="$classes->pluck('name', 'id')" />
                    <x-field name="amount" type="number" step="0.01" :label="__('Amount')" required />
                    <x-field name="due_on" type="date" :label="__('Due date')" />
                </div>
                <p class="small muted">{{ __('A class-specific amount replaces the "all classes" amount for that fee.') }}</p>
                <button class="btn btn-primary"><x-icon name="save" size="16" />{{ __('Save') }}</button>
            </form>
        </x-slot:footer>
    </x-table>
</div>
@endsection
