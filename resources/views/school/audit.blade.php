@extends('layouts.app')
@section('title', __('Audit trail'))
@section('subtitle', __('Sensitive operations: grade validation, publications, payment cancellations...'))
@section('content')
<x-filters>
    <x-select name="action" :options="$actions->mapWithKeys(fn ($a) => [$a => $a])" :value="request('action')" :placeholder="__('All actions')" onchange="this.form.submit()" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Details') }}</th><th>IP</th></x-slot:head>
    @forelse($logs as $l)
        <tr><td class="nowrap small">{{ $l->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $l->user?->name ?? '—' }}</td><td><code>{{ $l->action }}</code></td>
            <td class="small">{{ $l->subject_type }} #{{ $l->subject_id }}</td>
            <td class="small"><code>{{ $l->properties ? json_encode($l->properties, JSON_UNESCAPED_UNICODE) : '' }}</code></td><td class="small">{{ $l->ip_address }}</td></tr>
    @empty <x-empty :colspan="6" icon="shield" /> @endforelse
    <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
</x-table>
@endsection
