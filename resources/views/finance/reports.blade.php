@extends('layouts.app')
@section('title', __('Financial reports'))
@section('actions')
    <x-year-filter :year="$year" />
    <a class="btn" href="{{ route('finance.export', request()->query()) }}"><x-icon name="download" size="16" />{{ __('Export debtors (Excel)') }}</a> <a class="btn" href="{{ route('finance.export', request()->query() + ['format' => 'csv']) }}"><x-icon name="download" size="16" />CSV</a>
@endsection
@section('content')
<x-filters :keep="['year_id' => $year->id]">
    <x-field name="from" type="date" :label="__('From')" :value="$from->toDateString()" />
    <x-field name="to" type="date" :label="__('To')" :value="$to->toDateString()" />
</x-filters>
<div class="stats">
    <x-stat :label="__('Total billed')" :value="money($totals['billed'])" icon="file" tone="navy" />
    <x-stat :label="__('Total collected')" :value="money($totals['collected'])" icon="wallet" tone="teal" />
    <x-stat :label="__('Remaining to be paid')" :value="money($totals['billed'] - $totals['collected'])" icon="trending" tone="gold" />
    <x-stat :label="__('Collected in the period')" :value="money($totals['period'])" icon="calendar" tone="blue" />
</div>
<div class="grid g2">
    <x-table :title="__('By class')" icon="grid">
        <x-slot:head><th>{{ __('Class') }}</th><th class="num">{{ __('Billed') }}</th><th class="num">{{ __('Collected') }}</th><th class="num">%</th></x-slot:head>
        @forelse($byClass as $c)<tr><td>{{ $c->class }}</td><td class="num">{{ money($c->billed) }}</td><td class="num">{{ money($c->collected) }}</td><td class="num">{{ $c->billed > 0 ? round($c->collected / $c->billed * 100) : 0 }}</td></tr>
        @empty <x-empty :colspan="4" /> @endforelse
    </x-table>
    <div>
        <x-table :title="__('Monthly')" icon="calendar">
            <x-slot:head><th>{{ __('Month') }}</th><th class="num">{{ __('Payments') }}</th><th class="num">{{ __('Amount') }}</th></x-slot:head>
            @forelse($monthly as $m)<tr><td>{{ $m->month }}</td><td class="num">{{ $m->count }}</td><td class="num">{{ money($m->total) }}</td></tr>
            @empty <x-empty :colspan="3" /> @endforelse
        </x-table>
        <x-table :title="__('By payment method')" icon="wallet">
            @forelse($methods as $m)<tr><td>{{ __('enums.payment_method.'.$m->method) }}</td><td class="num">{{ money($m->total) }}</td></tr>
            @empty <x-empty :colspan="2" /> @endforelse
        </x-table>
    </div>
    <x-table :title="__('Daily')" icon="clock">
        <x-slot:head><th>{{ __('Day') }}</th><th class="num">{{ __('Payments') }}</th><th class="num">{{ __('Amount') }}</th></x-slot:head>
        @forelse($daily as $d)<tr><td>{{ \Carbon\Carbon::parse($d->day)->format('d/m/Y') }}</td><td class="num">{{ $d->count }}</td><td class="num">{{ money($d->total) }}</td></tr>
        @empty <x-empty :colspan="3" /> @endforelse
    </x-table>
    <x-table :title="__('Debtors')" icon="users" :count="$debtors->count()">
        <x-slot:head><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th><th class="num">{{ __('Balance') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($debtors as $i)<tr><td>{{ $i->student->full_name }}</td><td>{{ $i->enrollment?->schoolClass?->name }}</td><td class="num">{{ money($i->balance()) }}</td>
            <x-row-actions><x-action :href="route('invoices.show', $i)" icon="eye" :label="__('View the invoice')" /></x-row-actions></tr>
        @empty <x-empty :colspan="4" /> @endforelse
    </x-table>
</div>
@endsection
