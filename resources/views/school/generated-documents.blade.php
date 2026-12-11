@extends('layouts.app')
@section('title', __('My documents'))
@section('subtitle', __('Large PDFs (class report cards, examination lists) are prepared in the background; you are notified when they are ready.'))
@section('content')
@if($stuck)
    <div class="alert alert-info">{{ __('Some documents have been waiting for more than two minutes: check that the queue worker is running (php artisan queue:work).') }}</div>
@endif
<x-table>
    <x-slot:head><th>{{ __('Requested on') }}</th><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Size') }}</th><th>{{ __('Available until') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($documents as $d)
        <tr><td class="small nowrap">{{ $d->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $d->title }}@if($d->error && $d->status === 'failed')<br><span class="small" style="color:var(--red)">{{ \Illuminate\Support\Str::limit($d->error, 140) }}</span>@endif</td>
            <td>{!! status_badge($d->status) !!}</td>
            <td class="num small">{{ $d->size ? number_format($d->size / 1024, 0, ',', ' ').' Ko' : '' }}</td>
            <td class="small">{{ $d->expires_at?->format('d/m/Y H:i') }}</td>
            <x-row-actions>
                @if($d->isReady())<a class="btn btn-sm btn-primary" href="{{ route('generated-documents.download', $d) }}"><x-icon name="download" size="14" />{{ __('Download') }}</a>@endif
                @if($d->status === 'failed')<form method="POST" action="{{ route('generated-documents.retry', $d) }}">@csrf<button class="btn btn-sm"><x-icon name="refresh" size="14" />{{ __('Retry') }}</button></form>@endif
                @unless(in_array($d->status, ['queued', 'processing'], true))
                    <form method="POST" action="{{ route('generated-documents.destroy', $d) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" size="14" /></button></form>
                @endunless
            </x-row-actions></tr>
    @empty
        <x-empty :colspan="6" :message="__('No document yet.')" icon="file" />
    @endforelse
    <x-slot:footer>{{ $documents->links() }}</x-slot:footer>
</x-table>
@if($documents->contains(fn ($d) => in_array($d->status, ['queued', 'processing'], true)))
    <script>setTimeout(() => location.reload(), 5000);</script>
@endif
@endsection
