@extends('layouts.app')
@section('title', __('E-mails & SMS'))
@section('subtitle', __('Messages sent by every school, with their delivery status.'))
@section('content')
<x-filters>
    <x-select name="school_id" :label="__('School')" :options="['' => __('All')] + $schools->pluck('name', 'id')->all()" :value="request('school_id')" />
    <x-select name="status" :label="__('Status')" :options="['' => __('All')] + collect(['pending', 'sending', 'sent', 'failed', 'cancelled'])->mapWithKeys(fn ($s) => [$s => __('enums.status.'.$s).' ('.($counts[$s] ?? 0).')'])->all()" :value="request('status')" />
    <x-select name="channel" :label="__('Channel')" :options="['' => __('All'), 'mail' => __('E-mail'), 'sms' => 'SMS']" :value="request('channel')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('School') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Recipient') }}</th><th>{{ __('Message') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Attempts') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($deliveries as $d)
        <tr><td class="small nowrap">{{ $d->created_at->format('d/m/Y H:i') }}</td>
            <td class="small">{{ $d->school?->name }}</td>
            <td>{{ $d->channel === 'mail' ? __('E-mail') : 'SMS' }}</td>
            <td>{{ $d->recipient_name }}<br><span class="small muted">{{ $d->recipient }}</span></td>
            <td class="small">{{ \Illuminate\Support\Str::limit($d->body, 120) }}</td>
            <td>{!! status_badge($d->status) !!}
                @if($d->last_error)<br><span class="small" style="color:var(--red)">{{ \Illuminate\Support\Str::limit($d->last_error, 80) }}</span>@endif</td>
            <td class="num">{{ $d->attempts }}</td>
            <td></td></tr>
    @empty
        <x-empty :colspan="8" :message="__('No message yet.')" icon="mail" />
    @endforelse
    <x-slot:footer>{{ $deliveries->links() }}</x-slot:footer>
</x-table>
@endsection
