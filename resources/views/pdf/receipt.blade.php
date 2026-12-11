<html><head>@include('pdf._head')</head><body>
@include('pdf._header', ['title' => __('Payment receipt')])
<h1 class="center" style="margin:14px 0">{{ __('RECEIPT') }} N° {{ $payment->receipt->number }}</h1>
<table>
    <tr><th style="width:35%">{{ __('Student') }}</th><td>{{ $payment->student->full_name }} ({{ $payment->student->matricule }})</td></tr>
    <tr><th>{{ __('Class') }}</th><td>{{ $payment->invoice->enrollment?->schoolClass?->name }}</td></tr>
    <tr><th>{{ __('Invoice') }}</th><td>{{ $payment->invoice->number }}</td></tr>
    <tr><th>{{ __('Amount') }}</th><td><strong style="font-size:13px">{{ money($payment->amount, $school->currency) }}</strong></td></tr>
    <tr><th>{{ __('Date') }}</th><td>{{ $payment->paid_on->format('d/m/Y') }}</td></tr>
    <tr><th>{{ __('Payment method') }}</th><td>{{ __('enums.payment_method.'.$payment->method) }} {{ $payment->reference ? '— '.$payment->reference : '' }}</td></tr>
    <tr><th>{{ __('Reason') }}</th><td>{{ $payment->reason }}</td></tr>
    <tr><th>{{ __('Balance remaining') }}</th><td>{{ money($payment->invoice->balance(), $school->currency) }}</td></tr>
    <tr><th>{{ __('Received by') }}</th><td>{{ $payment->receiver?->name }}</td></tr>
    @if($payment->status === 'cancelled')<tr><th>{{ __('Status') }}</th><td><strong>{{ __('enums.status.cancelled') }}</strong> — {{ $payment->cancel_reason }}</td></tr>@endif
</table>
<table class="noborder" style="margin-top:30px"><tr><td></td><td class="center" style="width:40%"><strong>{{ __('Signature & stamp') }}</strong><br><br><br>________________</td></tr></table>
</body></html>
