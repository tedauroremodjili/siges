@extends('layouts.app')
@section('title', __('Invoice').' '.$invoice->number)
@section('subtitle', $invoice->student->full_name.' · '.$invoice->student->matricule.' · '.($invoice->enrollment?->schoolClass?->name ?? '').' · '.$invoice->academicYear->name)
@section('actions')
    {!! status_badge($invoice->status) !!}
    <a class="btn btn-ghost" href="{{ route('invoices.index', ['year_id' => $invoice->academic_year_id]) }}"><x-icon name="arrow-left" size="16" />{{ __('Invoices & payments') }}</a>
@endsection
@section('content')
@if(session('receipt_id'))<div class="alert alert-info"><x-icon name="download" size="16" /> <a href="{{ route('payments.receipt', session('receipt_id')) }}">{{ __('Download the receipt') }} (PDF)</a></div>@endif
<div class="stats">
    <x-stat :label="__('Total')" :value="money($invoice->total)" icon="file" tone="navy" />
    <x-stat :label="__('Paid')" :value="money($invoice->paid)" icon="wallet" tone="teal" />
    <x-stat :label="__('Balance due')" :value="money($invoice->balance())" icon="trending" :tone="$invoice->balance() > 0 ? 'gold' : 'teal'" />
</div>
<div class="grid g2">
    <x-table :title="__('Items')" icon="file" :count="$invoice->items->count()">
        @foreach($invoice->items as $it)<tr><td>{{ $it->label }}</td><td class="small">{{ $it->due_on?->format('d/m/Y') }}</td><td class="num">{{ money($it->amount) }}</td></tr>@endforeach
        <tr><th colspan="2">{{ __('Total') }}</th><th class="num">{{ money($invoice->total) }}</th></tr>
        <tr><td colspan="2">{{ __('Paid') }}</td><td class="num">{{ money($invoice->paid) }}</td></tr>
        <tr><th colspan="2">{{ __('Balance due') }}</th><th class="num">{{ money($invoice->balance()) }}</th></tr>
    </x-table>
    @can('payments.manage')
    @if($invoice->balance() > 0 && $invoice->status !== 'cancelled')
    <x-card :title="__('Record a payment')" icon="wallet">
        <form method="POST" action="{{ route('invoices.pay', $invoice) }}">@csrf
            <div class="form-grid">
                <x-field name="amount" type="number" step="0.01" :label="__('Amount')" :value="$invoice->balance()" required :hint="__('Partial payments are accepted.')" />
                <x-field name="paid_on" type="date" :label="__('Date')" :value="today()->toDateString()" required />
                <x-select name="method" :label="__('Payment method')" :options="collect(\App\Domain\Finance\Models\Payment::METHODS)->mapWithKeys(fn ($m) => [$m => __('enums.payment_method.'.$m)])" />
                <x-field name="reference" :label="__('Reference')" />
            </div>
            <x-field name="reason" :label="__('Reason')" :placeholder="__('Tuition 1st instalment...')" />
            <x-form-actions :label="__('Record the payment')" />
        </form>
    </x-card>
    @endif
    @endcan
</div>
<x-table :title="__('Payment history')" icon="clock" :count="$invoice->payments->count()">
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Receipt') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Method') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Received by') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($invoice->payments as $p)
        <tr @if($p->status === 'cancelled') class="muted" @endif><td>{{ $p->paid_on->format('d/m/Y') }}</td><td>{{ $p->receipt?->number }}</td><td class="num">{{ money($p->amount) }}</td><td>{{ __('enums.payment_method.'.$p->method) }}</td>
            <td class="small">{{ $p->reference }} {{ $p->reason }}</td><td class="small">{{ $p->receiver?->name }}</td>
            <td>{!! status_badge($p->status) !!} @if($p->cancel_reason)<span class="small">{{ $p->cancel_reason }}</span>@endif</td>
            <x-row-actions>@if($p->receipt)<a class="btn btn-sm" href="{{ route('payments.receipt', $p) }}"><x-icon name="print" size="14" />{{ __('Receipt') }}</a>@endif
                @can('payments.cancel')@if($p->status === 'valid')
                    <form method="POST" action="{{ route('payments.cancel', $p) }}" class="inline-form">@csrf<input type="text" name="cancel_reason" placeholder="{{ __('Reason') }}" required style="width:140px"><button class="btn btn-sm btn-danger" data-confirm="{{ __('Cancel this payment?') }}"><x-icon name="x" size="14" />{{ __('Cancel') }}</button></form>
                @endif @endcan</x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No payment.')" /> @endforelse
</x-table>
@include('partials.lifecycle', ['subject' => $invoice, 'type' => 'invoice'])
@endsection
