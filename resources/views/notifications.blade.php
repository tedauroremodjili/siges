@extends('layouts.app')
@section('title', __('Notifications'))
@section('actions')
    <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn"><x-icon name="check" size="16" />{{ __('Mark all as read') }}</button></form>
@endsection
@section('content')
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Message') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($notifications as $n)
        <tr @if(! $n->read_at) style="font-weight:600" @endif>
            <td class="nowrap">{{ $n->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ __($n->data['key'] ?? '', $n->data['params'] ?? []) }}</td>
            <x-row-actions>@if(! empty($n->data['url']))<a class="btn btn-sm" href="{{ url($n->data['url']) }}"><x-icon name="eye" size="14" />{{ __('Open') }}</a>@endif</x-row-actions>
        </tr>
    @empty
        <x-empty :colspan="3" :message="__('No notification.')" icon="bell" />
    @endforelse
    <x-slot:footer>{{ $notifications->links() }}</x-slot:footer>
</x-table>
@endsection
