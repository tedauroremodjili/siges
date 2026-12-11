@extends('layouts.app')
@section('title', __('Staff'))
@section('actions')@can('staff.manage')<a class="btn btn-primary" href="{{ route('staff.create') }}"><x-icon name="plus" size="16" />{{ __('New staff member') }}</a>@endcan @endsection

@push('scripts')
<script>
    // Deactivating records a departure: the reason is asked before sending.
    document.querySelectorAll('form[data-reason]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const reason = prompt(form.dataset.reason);
            if (!reason || !reason.trim()) { e.preventDefault(); return; }
            form.querySelector('input[name=reason]').value = reason.trim();
        });
    });
</script>
@endpush
@section('content')
<x-filters>
    <x-field name="q" :value="request('q')" :placeholder="__('Search')" />
    <x-select name="type" :options="['teachers' => __('Teachers only')]" :value="request('type')" :placeholder="__('Everyone')" />
    <x-select name="status" :options="collect(array_keys(\App\Domain\Staff\Models\StaffMember::LIFECYCLE))->mapWithKeys(fn ($s) => [$s => __('enums.status.'.$s)])" :value="request('status')" :placeholder="__('All statuses')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Staff number') }}</th><th>{{ __('Name') }}</th><th>{{ __('Position') }}</th><th>{{ __('Subjects') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Account') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($staff as $m)
        <tr @if($m->status === 'left') class="muted" @endif><td><code>{{ $m->staff_number }}</code></td><td>{{ $m->full_name }}</td><td>{{ $m->position }} @if($m->is_teacher)<span class="badge badge-blue">{{ __('teacher') }}</span>@endif</td>
            <td class="small">{{ $m->subjects->pluck('code')->join(', ') }}</td><td>{{ $m->phone }}</td><td class="small">{{ $m->user?->email ?? '—' }}</td><td>{!! status_badge($m->status) !!}</td>
            <x-row-actions><x-action :href="route('staff.show', $m)" icon="eye" :label="__('View')" />
                @can('staff.manage')
                    <x-action :href="route('staff.edit', $m)" icon="edit" :label="__('Edit')" />
                    @if($m->status === 'left')
                        <x-action :href="route('staff.reactivate', $m)" method="POST" icon="refresh" :label="__('Reactivate')" :confirm="__('Reactivate :name?', ['name' => $m->full_name])" />
                    @else
                        <form method="POST" action="{{ route('staff.deactivate', $m) }}" data-reason="{{ __('Why is :name leaving? (resignation, end of contract, transfer…)', ['name' => $m->full_name]) }}">@csrf
                            <input type="hidden" name="reason">
                            <button class="btn btn-sm" title="{{ __('Deactivate') }}" aria-label="{{ __('Deactivate') }}"><x-icon name="ban" size="14" />{{ __('Deactivate') }}</button>
                        </form>
                    @endif
                    <x-action :href="route('staff.destroy', $m)" method="DELETE" icon="trash" :label="__('Delete')" danger
                              :confirm="__('Delete :name for good? Only possible for a record created by mistake, without any history.', ['name' => $m->full_name])" />
                @endcan</x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No staff member yet.')" /> @endforelse
    <x-slot:footer>{{ $staff->links() }}</x-slot:footer>
</x-table>
@endsection

@push('scripts')
<script>
    // Deactivating records a departure: the reason is asked before sending.
    document.querySelectorAll('form[data-reason]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const reason = prompt(form.dataset.reason);
            if (!reason || !reason.trim()) { e.preventDefault(); return; }
            form.querySelector('input[name=reason]').value = reason.trim();
        });
    });
</script>
@endpush
