@extends('layouts.app')
@section('title', __('Invoices & payments'))
@section('actions')<x-year-filter :year="$year" />@endsection
@section('content')
<x-filters :keep="['year_id' => $year->id]">
    <x-field name="q" :value="request('q')" :placeholder="__('Student, matricule or invoice no.')" />
    <x-select name="class_id" :options="$classes->pluck('name', 'id')" :value="request('class_id')" :placeholder="__('All classes')" />
    <x-select name="status" :options="collect(['unpaid', 'partial', 'paid', 'cancelled'])->mapWithKeys(fn ($s) => [$s => __('enums.status.'.$s)])" :value="request('status')" :placeholder="__('All statuses')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Invoice') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Paid') }}</th><th class="num">{{ __('Balance') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($invoices as $i)
        <tr><td>{{ $i->number }}</td><td>{{ $i->student->full_name }} <span class="muted small">{{ $i->student->matricule }}</span></td><td>{{ $i->enrollment?->schoolClass?->name }}</td>
            <td class="num">{{ money($i->total) }}</td><td class="num">{{ money($i->paid) }}</td><td class="num"><strong>{{ money($i->balance()) }}</strong></td><td>{!! status_badge($i->status) !!}</td>
            <x-row-actions><a class="btn btn-sm" href="{{ route('invoices.show', $i) }}" title="{{ __('View') }}" aria-label="{{ __('View') }}"><x-icon name="eye" size="14" /></a></x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No invoice. Configure the fees, then generate the invoices.')" /> @endforelse
    <x-slot:footer>{{ $invoices->links() }}</x-slot:footer>
</x-table>
@endsection
