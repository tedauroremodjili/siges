@extends('layouts.app')
@section('title', __('Fees'))
@section('subtitle', __('Invoices and what is left to pay.'))
@section('content')
@forelse($children as $c)
    @php($balance = $c['invoices']->sum(fn ($i) => $i->balance()))
    @if($children->count() > 1)<div class="section-title"><h2>{{ $c['student']->full_name }}</h2></div>@endif
    <div class="stats">
        <x-stat :label="__('Total')" :value="money($c['invoices']->sum('total'))" icon="file" tone="navy" />
        <x-stat :label="__('Paid')" :value="money($c['invoices']->sum('total') - $balance)" icon="check" tone="teal" />
        <x-stat :label="__('Balance')" :value="money($balance)" icon="wallet" :tone="$balance > 0 ? 'red' : 'teal'" />
    </div>
    <x-table :title="__('Invoices')" icon="wallet" :count="$c['invoices']->count()">
        <x-slot:head><th>{{ __('Invoice') }}</th><th>{{ __('Year') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Balance') }}</th><th>{{ __('Status') }}</th></x-slot:head>
        @forelse($c['invoices'] as $i)
            <tr><td><code>{{ $i->number }}</code></td><td>{{ $i->academicYear->name }}</td><td class="num">{{ money($i->total) }}</td><td class="num"><strong>{{ money($i->balance()) }}</strong></td><td>{!! status_badge($i->status) !!}</td></tr>
        @empty <x-empty :colspan="5" :message="__('No invoice.')" icon="wallet" /> @endforelse
    </x-table>
@empty
    @include('portal._empty')
@endforelse
@endsection
