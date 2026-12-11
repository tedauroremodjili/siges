@extends('layouts.app')
@section('title', $member->full_name)
@section('subtitle', $member->position.' · '.$member->staff_number)
@section('actions')
    <a class="btn btn-ghost" href="{{ route('staff.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Staff') }}</a>
    @if($member->is_teacher)<a class="btn" href="{{ route('timetable.index', ['view' => 'teacher', 'id' => $member->id]) }}"><x-icon name="clock" size="16" />{{ __('Timetable') }}</a>@endif
    @can('staff.manage')<a class="btn" href="{{ route('staff.edit', $member) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endcan
@endsection
@section('content')
<div class="grid g2">
    <x-card :title="__('Identity')" icon="user">
        @php
            $photo = photo_src($member->photo_path);
        @endphp
        <div class="person-head">
            <div class="photo-preview">@if($photo)<img src="{{ $photo }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($member->last_name, 0, 1).mb_substr($member->first_name, 0, 1)) }}</span>@endif</div>
            <div><strong>{{ $member->full_name }}</strong><br><span class="muted small">{{ $member->position }} · <code>{{ $member->staff_number }}</code></span></div>
        </div>
        <dl class="kv">
            <dt>{{ __('Phone') }}</dt><dd>{{ $member->phone ?? '—' }}</dd>
            <dt>{{ __('Email') }}</dt><dd>{{ $member->email ?? '—' }}</dd>
            <dt>{{ __('Address') }}</dt><dd>{{ $member->address ?? '—' }}</dd>
            <dt>{{ __('Hire date') }}</dt><dd>{{ $member->hired_on?->format('d/m/Y') ?? '—' }}</dd>
            <dt>{{ __('Status') }}</dt><dd>{!! status_badge($member->status) !!}</dd>
            <dt>{{ __('User account') }}</dt><dd>{{ $member->user?->email ?? '—' }}</dd>
            <dt>{{ __('Subjects') }}</dt><dd>{{ $member->subjects->pluck('name')->join(', ') ?: '—' }}</dd>
        </dl>
    </x-card>
    @if($member->is_teacher)
    <div>
        <x-card :title="__('Assignments').' '.($year?->name ?? '')" icon="link">
            @forelse($assignments as $a)<div class="list-item">{{ $a->schoolClass->name }} — {{ $a->subject->name }}</div>@empty<p class="muted">{{ __('None.') }}</p>@endforelse
        </x-card>
        <x-table :title="__('Availability')" icon="clock">
            @forelse($member->availabilities as $a)
                <tr><td>{{ day_name($a->day_of_week) }}</td><td>{{ substr($a->starts_at,0,5) }} – {{ substr($a->ends_at,0,5) }}</td>
                    <x-row-actions>@can('staff.manage')<form method="POST" action="{{ route('availabilities.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" size="14" /></button></form>@endcan</x-row-actions></tr>
            @empty
                <x-empty :colspan="3" :message="__('If no availability is declared, the teacher is considered available at any time.')" />
            @endforelse
            <x-slot:footer>
                @if($member->availabilities->isNotEmpty())<p class="small muted" style="margin:0 0 8px">{{ __('If no availability is declared, the teacher is considered available at any time.') }}</p>@endif
                @can('staff.manage')
                <form method="POST" action="{{ route('staff.availabilities', $member) }}" class="inline">@csrf
                    <x-select name="day_of_week" :label="__('Day')" :options="collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => day_name($d)])" />
                    <x-field name="starts_at" type="time" :label="__('From')" required />
                    <x-field name="ends_at" type="time" :label="__('To')" required />
                    <button class="btn"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
                </form>
                @endcan
            </x-slot:footer>
        </x-table>
    </div>
    @endif
    <x-card :title="__('Documents')" icon="file">
        @include('partials.documents', ['owner' => $member, 'ownerType' => 'staff'])
    </x-card>
</div>
@include('partials.lifecycle', ['subject' => $member ?? $staff, 'type' => 'staff'])
@endsection
