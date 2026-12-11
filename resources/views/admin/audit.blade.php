@extends('layouts.app')
@section('title', __('Platform audit trail'))
@section('subtitle', __('Every sensitive operation, in every school and on the platform.'))
@section('content')
<x-filters>
    <x-select name="school_id" :label="__('School')" :options="['' => __('All'), 'platform' => __('Platform')] + $schools->pluck('name', 'id')->all()" :value="request('school_id')" />
    <x-select name="action" :label="__('Action')" :options="['' => __('All actions')] + $actions->mapWithKeys(fn ($a) => [$a => $a])->all()" :value="request('action')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('School') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Details') }}</th><th>IP</th></x-slot:head>
    @forelse($logs as $l)
        <tr><td class="nowrap small">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
            <td class="small">{{ $l->school?->name ?? __('Platform') }}</td>
            <td>{{ $l->user?->name ?? '—' }}</td><td><code>{{ $l->action }}</code></td>
            <td class="small">{{ $l->subject_type }} #{{ $l->subject_id }}</td>
            <td class="small"><code>{{ $l->properties ? \Illuminate\Support\Str::limit(json_encode($l->properties, JSON_UNESCAPED_UNICODE), 160) : '' }}</code></td>
            <td class="small">{{ $l->ip_address }}</td></tr>
    @empty <x-empty :colspan="7" icon="shield" /> @endforelse
    <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
</x-table>
@endsection
