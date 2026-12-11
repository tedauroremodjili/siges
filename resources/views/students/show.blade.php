@extends('layouts.app')
@section('title', $student->full_name)
@section('subtitle', __('Matricule').': '.$student->matricule)
@section('actions')
    {!! status_badge($student->status) !!}
    <a class="btn btn-ghost" href="{{ route('students.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Students') }}</a>
    @can('students.edit')<a class="btn" href="{{ route('students.edit', $student) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endcan
    @can('students.delete')
        @if($student->canTransitionTo('archived'))<form method="POST" action="{{ route('students.destroy', $student) }}">@csrf @method('DELETE')<button class="btn btn-danger" data-confirm="{{ __('Archive this student record?') }}"><x-icon name="trash" size="16" />{{ __('Archive') }}</button></form>@endif
    @endcan
@endsection
@section('content')
<div class="grid g2">
    <x-card :title="__('Identity')" icon="student">
        <div style="display:flex;gap:16px">
            @if($photo)<img src="{{ $photo }}" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:8px">@endif
            <dl class="kv" style="flex:1">
                <dt>{{ __('Sex') }}</dt><dd>{{ $student->gender ?? '—' }}</dd>
                <dt>{{ __('Birth') }}</dt><dd>{{ $student->birth_date?->format('d/m/Y') }} {{ $student->birth_place ? '— '.$student->birth_place : '' }}</dd>
                <dt>{{ __('Address') }}</dt><dd>{{ $student->address ?? '—' }}</dd>
                <dt>{{ __('Phone') }}</dt><dd>{{ $student->phone ?? '—' }}</dd>
                <dt>{{ __('Email') }}</dt><dd>{{ $student->email ?? '—' }}</dd>
                <dt>{{ __('Administrative information') }}</dt><dd>{{ $student->administrative_notes ?? '—' }}</dd>
            </dl>
        </div>
    </x-card>
    <x-card :title="__('Parents / Guardians')" icon="users">
        @forelse($student->guardians as $g)
            <div class="list-item" style="display:block"><strong>{{ $g->full_name }}</strong> <span class="muted">{{ $g->relationship }}</span> @if($g->pivot->is_primary)<span class="badge badge-blue">{{ __('primary') }}</span>@endif
                <div class="small">{{ $g->phone }} {{ $g->email }} {{ $g->occupation ? '· '.$g->occupation : '' }}</div></div>
        @empty <p class="muted">{{ __('No guardian.') }}</p> @endforelse
        @can('students.edit')
        <details style="margin-top:10px"><summary>+ {{ __('Add a guardian') }}</summary>
            <form method="POST" action="{{ route('students.guardians', $student) }}" style="margin-top:8px">@csrf
                <div class="form-grid"><x-field name="full_name" :label="__('Full name')" required /><x-field name="relationship" :label="__('Relationship')" />
                <x-field name="phone" :label="__('Phone')" /><x-field name="email" type="email" :label="__('Email')" /></div>
                <button class="btn"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
            </form>
        </details>
        @endcan
    </x-card>
</div>

@if($currentSchool?->moduleEnabled('portal'))
@php($account = $student->user_id ? \App\Domain\Identity\Models\User::find($student->user_id) : null)
<x-card :title="__('Student access')" icon="user">
    {{-- Students sign in with their matricule alone: the access opens at the first sign-in. --}}
    <p>{{ __('The student signs in on the "Student" tab of the login page with the matricule :m alone, no password.', ['m' => $student->matricule]) }}</p>
    @if($account)
        <p class="muted small">{!! status_badge($account->is_active ? 'active' : 'inactive') !!} · {{ __('Last sign-in') }}: {{ $account->last_login_at?->format('d/m/Y H:i') ?? __('never') }}</p>
        @can('users.manage')<a class="btn btn-sm btn-ghost" href="{{ route('users.edit', $account) }}">{{ __('Close or reopen the access') }}</a>@endcan
    @else
        <p class="muted small">{{ __('The access opens at the first sign-in.') }}</p>
    @endif
</x-card>
@endif

<x-table :title="__('School history')" icon="clipboard" :count="$student->enrollments->count()">
    <x-slot:head><th>{{ __('Year') }}</th><th>{{ __('Class') }}</th><th>{{ __('Annual matricule') }}</th><th>{{ __('Enrolled on') }}</th><th>{{ __('Status') }}</th><th>{{ __('Decision') }}</th><th class="num">{{ __('Annual average') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @foreach($student->enrollments as $e)
        <tr><td>{{ $e->academicYear->name }}</td><td>{{ $e->schoolClass->name }}</td><td><code>{{ $e->annual_matricule }}</code></td><td>{{ $e->enrolled_on->format('d/m/Y') }}</td>
            <td>{!! status_badge($e->status) !!}</td><td>{{ $e->decision ? __('enums.decision.'.$e->decision) : '—' }}</td><td class="num">{{ avg_fmt($e->annual_average) }}</td>
            <x-row-actions>@can('students.edit')@if($e->status === 'active')
                <form method="POST" action="{{ route('enrollments.class', $e) }}" class="inline-form">@csrf
                    <select name="class_id" style="width:auto">@foreach($classes as $c)<option value="{{ $c->id }}" @selected($c->id === $e->class_id)>{{ $c->name }}</option>@endforeach</select>
                    <button class="btn btn-sm"><x-icon name="arrow-right" size="14" />{{ __('Change class') }}</button></form>
            @endif @endcan</x-row-actions></tr>
    @endforeach
    @can('students.edit')
    <x-slot:footer>
        <div class="inline">
            <form method="POST" action="{{ route('students.enroll', $student) }}" class="inline">@csrf
                <x-select name="academic_year_id" :label="__('Re-enrol for')" :options="$years->pluck('name', 'id')" />
                <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" />
                <button class="btn"><x-icon name="plus" size="16" />{{ __('Enrol') }}</button>
            </form>
            @if($student->status === 'active')
            <form method="POST" action="{{ route('students.transfer', $student) }}" class="inline">@csrf
                <x-field name="reason" :label="__('Transfer reason')" />
                <button class="btn btn-danger" data-confirm="{{ __('Transfer this student out of the school?') }}">{{ __('Transfer out') }}</button>
            </form>
            @endif
        </div>
    </x-slot:footer>
    @endcan
</x-table>

<div class="grid g2">
    <x-table :title="__('Report cards')" icon="award" :count="$student->reportCards->count()">
        @forelse($student->reportCards as $c)
            <tr><td>{{ $c->academicYear->name }}</td><td>{{ $c->period?->name ?? __('Annual') }}</td><td class="num">{{ avg_fmt($c->general_average) }}</td><td>{{ $c->rank ? $c->rank.'/'.$c->class_size : '' }}</td><td>{!! status_badge($c->status) !!}</td>
                <x-row-actions>@can('reportcards.view')<a class="btn btn-sm" href="{{ route('report-cards.show', $c) }}"><x-icon name="eye" size="14" />{{ __('Open') }}</a>@endcan</x-row-actions></tr>
        @empty <x-empty :colspan="6" :message="__('No report card.')" /> @endforelse
    </x-table>
    <x-table :title="__('Finance')" icon="wallet" :count="$student->invoices->count()">
        @forelse($student->invoices as $i)
            <tr><td>@can('finance.view')<a href="{{ route('invoices.show', $i) }}">{{ $i->number }}</a>@else{{ $i->number }}@endcan</td><td>{{ $i->academicYear->name }}</td>
                <td class="num">{{ money($i->total) }}</td><td class="num">{{ money($i->balance()) }}</td><td>{!! status_badge($i->status) !!}</td></tr>
        @empty <x-empty :colspan="5" :message="__('No invoice.')" /> @endforelse
    </x-table>
    <x-card :title="__('Disciplinary observations')" icon="clipboard">
        @forelse($student->disciplinaryNotes as $n)
            <div class="list-item" style="display:block"><span class="muted small">{{ $n->noted_on->format('d/m/Y') }} · {{ $n->author?->name }}</span><br>{{ $n->note }}</div>
        @empty <p class="muted">{{ __('None.') }}</p> @endforelse
        @can('students.edit')
        <form method="POST" action="{{ route('students.notes', $student) }}" style="margin-top:10px">@csrf
            <x-field name="noted_on" type="date" :label="__('Date')" :value="today()->toDateString()" />
            <x-field name="note" type="textarea" :label="__('Observation')" required />
            <button class="btn"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
        </form>
        @endcan
    </x-card>
    <x-card :title="__('Documents')" icon="file">
        @include('partials.documents', ['owner' => $student, 'ownerType' => 'student'])
    </x-card>
</div>
@include('partials.lifecycle', ['subject' => $student, 'type' => 'student'])
@endsection
