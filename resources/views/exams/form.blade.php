@extends('layouts.app')
@section('title', $exam->exists ? $exam->name : __('New exam day'))
@section('subtitle', __('Choose the classes, then the rooms: the students are dispersed and every room gets its attendance list.'))
@section('actions')
    <a class="btn btn-ghost" href="{{ $exam->exists ? route('exams.show', $exam) : route('exams.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Examinations') }}</a>
@endsection
@section('content')
@php
    $selClasses = array_map('intval', old('classes', $exam->exists ? $exam->classes->pluck('id')->all() : []));
    $selRooms = array_map('intval', old('rooms', $exam->exists ? $exam->rooms->pluck('classroom_id')->all() : []));
    $selSubjects = array_values(array_filter(array_map('intval', old('subjects', $exam->exists ? $exam->subjects->pluck('id')->all() : []))));
@endphp
<form method="POST" action="{{ $exam->exists ? route('exams.update', $exam) : route('exams.store') }}" id="exam-plan">
    @csrf @if($exam->exists) @method('PUT') @endif
    <input type="hidden" name="year_id" value="{{ $year->id }}">

    {{-- Step 1: the day and its papers --}}
    @if($exam->exists)
    <x-card :title="'1 · '.__('Exam')" icon="clipboard">
        <div class="form-grid">
            <x-field name="name" :label="__('Exam name')" :value="$exam->name" required />
            <x-select name="academic_period_id" :label="__('Period')" placeholder="—" :options="$periods->pluck('name', 'id')" :value="$exam->academic_period_id" />
            <x-field name="held_on" type="date" :label="__('Date')" :value="$exam->held_on?->toDateString()" required />
            <x-field name="starts_at" type="time" :label="__('Start')" :value="substr((string) $exam->starts_at, 0, 5)" required />
            <x-field name="ends_at" type="time" :label="__('End')" :value="substr((string) $exam->ends_at, 0, 5)" required />
        </div>
        @if($subjects->isNotEmpty())
        <details class="pick-more" @if($selSubjects || $errors->has('subjects')) open @endif>
            <summary>{{ __('Subject of the paper') }} @if($selSubjects)<span class="muted small">· {{ $subjects->firstWhere('id', $selSubjects[0])?->name }}</span>@endif</summary>
            <p class="small muted" style="margin:6px 0 0">{{ __('One subject per paper: a student cannot sit two subjects at the same time.') }}</p>
            <div class="chips">
                <label class="chip"><input type="radio" name="subjects[]" value="" @checked(! $selSubjects)><span>{{ __('None') }}</span></label>
                @foreach($subjects as $s)
                    <label class="chip"><input type="radio" name="subjects[]" value="{{ $s->id }}" @checked(($selSubjects[0] ?? null) === $s->id)><span>{{ $s->name }}</span></label>
                @endforeach
            </div>
            @error('subjects')<div class="err">{{ $message }}</div>@enderror
        </details>
        @endif
    </x-card>
    @else
    @php($papers = old('papers', [['subject_id' => '', 'starts_at' => '08:00', 'ends_at' => '10:00']]))
    <x-card :title="'1 · '.__('Exam day')" icon="clipboard">
        <div class="form-grid">
            <x-field name="name" :label="__('Exam name')" :value="$exam->name" :placeholder="__('e.g. First term exams')" required />
            <x-select name="academic_period_id" :label="__('Period')" placeholder="—" :options="$periods->pluck('name', 'id')" :value="$exam->academic_period_id" />
            <x-field name="held_on" type="date" :label="__('Date')" :value="$exam->held_on?->toDateString()" required />
        </div>

        <h3 class="papers-title">{{ __('Papers of the day') }}</h3>
        <p class="small muted" style="margin:0 0 8px">{{ __('One line per subject. Each paper gets its own room plan, and the students change room from one paper to the next.') }}</p>
        <div class="papers" data-papers>
            @foreach($papers as $i => $paper)
                <div class="paper-row" data-paper>
                    <span class="paper-n" data-paper-n>{{ $i + 1 }}</span>
                    <label class="paper-field paper-subject"><span>{{ __('Subject') }}</span>
                        <select name="papers[{{ $i }}][subject_id]">
                            <option value="">—</option>
                            @foreach($subjects as $sub)<option value="{{ $sub->id }}" @selected((int) ($paper['subject_id'] ?? 0) === $sub->id)>{{ $sub->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="paper-field"><span>{{ __('Start') }}</span><input type="time" name="papers[{{ $i }}][starts_at]" value="{{ $paper['starts_at'] ?? '' }}" required></label>
                    <label class="paper-field"><span>{{ __('End') }}</span><input type="time" name="papers[{{ $i }}][ends_at]" value="{{ $paper['ends_at'] ?? '' }}" required></label>
                    <button type="button" class="icon-btn" data-paper-remove title="{{ __('Remove this paper') }}" aria-label="{{ __('Remove this paper') }}"><x-icon name="trash" size="16" /></button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm" data-paper-add><x-icon name="plus" size="14" />{{ __('Add a paper') }}</button>
        @foreach(collect($errors->get('papers'))->merge($errors->get('papers.*'))->flatten() as $message)<div class="err">{{ $message }}</div>@endforeach
    </x-card>
    @endif

    <div class="grid g2">
        {{-- Step 2: the classes, with their number of candidates --}}
        <x-card :title="'2 · '.__('Classes concerned')" icon="grid">
            <x-slot:actions>
                <button type="button" class="btn btn-sm btn-ghost" data-all="classes">{{ __('All') }}</button>
                <button type="button" class="btn btn-sm btn-ghost" data-none="classes">{{ __('None') }}</button>
            </x-slot:actions>
            <div class="pick-list">
                @foreach($classes as $c)
                    <label class="pick">
                        <input type="checkbox" name="classes[]" value="{{ $c->id }}" data-size="{{ $c->candidates_count }}" @checked(in_array($c->id, $selClasses, true))>
                        <span class="pick-name">{{ $c->name }}</span>
                        <span class="pick-num">{{ trans_choice(':count student|:count students', $c->candidates_count) }}</span>
                    </label>
                @endforeach
            </div>
            @foreach($errors->get('classes') as $message)<div class="err">{{ $message }}</div>@endforeach
        </x-card>

        {{-- Step 3: the rooms, chosen against the number of candidates --}}
        <x-card :title="'3 · '.__('Exam rooms')" icon="door">
            <x-slot:actions>
                <button type="button" class="btn btn-sm" data-auto-rooms><x-icon name="layers" size="14" />{{ __('Choose automatically') }}</button>
                <button type="button" class="btn btn-sm btn-ghost" data-none="rooms">{{ __('None') }}</button>
            </x-slot:actions>
            @if($classrooms->isEmpty())
                <p class="muted">{{ __('No room yet.') }} @can('timetable.manage')<a href="{{ route('classrooms.index') }}">{{ __('Manage rooms') }}</a>@endcan</p>
            @else
            <div class="pick-list">
                @foreach($classrooms as $room)
                    <label class="pick">
                        <input type="checkbox" name="rooms[]" value="{{ $room->id }}" data-size="{{ $room->examCapacity() }}" @checked(in_array($room->id, $selRooms, true))>
                        <span class="pick-name">{{ $room->name }}</span>
                        <span class="pick-num">{{ trans_choice(':count seat|:count seats', $room->examCapacity()) }}</span>
                    </label>
                @endforeach
            </div>
            @endif
            @error('rooms')<div class="err">{{ $message }}</div>@enderror
        </x-card>
    </div>

    {{-- Live balance: candidates against seats --}}
    <div class="plan-balance" id="plan-balance" aria-live="polite">
        <div class="pb-figures">
            <span><strong data-total="classes">0</strong> {{ __('candidates') }}</span>
            <span class="pb-sep">/</span>
            <span><strong data-total="rooms">0</strong> {{ __('seats') }}</span>
        </div>
        <div class="bar" style="flex:1"><span data-bar style="width:0"></span></div>
        <div class="pb-state small" data-state
             data-empty="{{ __('Select at least one class.') }}"
             data-auto="{{ __('No room selected: the rooms will be chosen automatically.') }}"
             data-ok="{{ __('Enough seats: the students will be dispersed through the selected rooms.') }}"
             data-missing="{{ __(':n seat(s) missing: add a room.') }}"></div>
    </div>

    <details class="pick-more">
        <summary>{{ __('Allocation method') }} · <span class="muted">{{ __('enums.method.'.($exam->allocation_method ?: 'balanced')) }}</span></summary>
        <div style="max-width:360px;margin-top:10px">
            <x-select name="allocation_method" :options="collect($methods)->mapWithKeys(fn ($m) => [$m => __('enums.method.'.$m)])" :value="$exam->allocation_method ?: 'balanced'" />
            <p class="small muted">{{ __('Balanced: every room mixes the classes, neighbours come from different classes.') }}</p>
        </div>
    </details>

    <x-form-actions :cancel="$exam->exists ? route('exams.show', $exam) : route('exams.index')" :label="__('Save and disperse the students')" />
</form>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('exam-plan');
    if (!form) return;
    const boxes = name => [...form.querySelectorAll('input[name="' + name + '[]"]')];
    const sum = name => boxes(name).filter(b => b.checked).reduce((t, b) => t + (+b.dataset.size || 0), 0);
    const state = form.querySelector('[data-state]');

    function refresh() {
        const students = sum('classes'), seats = sum('rooms');
        const anyRoom = boxes('rooms').some(b => b.checked);
        form.querySelector('[data-total="classes"]').textContent = students;
        form.querySelector('[data-total="rooms"]').textContent = seats;
        const bar = form.querySelector('[data-bar]');
        bar.style.width = (students ? Math.min(100, Math.round(seats / students * 100)) : 0) + '%';
        bar.parentElement.classList.toggle('full', anyRoom && seats < students);
        let msg, cls;
        if (!students) { msg = state.dataset.empty; cls = ''; }
        else if (!anyRoom) { msg = state.dataset.auto; cls = ''; }
        else if (seats >= students) { msg = state.dataset.ok; cls = 'ok'; }
        else { msg = state.dataset.missing.replace(':n', students - seats); cls = 'missing'; }
        state.textContent = msg;
        state.className = 'pb-state small ' + cls;
        form.querySelectorAll('.pick').forEach(p => p.classList.toggle('on', p.querySelector('input').checked));
    }

    form.addEventListener('change', refresh);
    form.querySelectorAll('[data-all]').forEach(b => b.addEventListener('click', () => { boxes(b.dataset.all).forEach(x => x.checked = true); refresh(); }));
    form.querySelectorAll('[data-none]').forEach(b => b.addEventListener('click', () => { boxes(b.dataset.none).forEach(x => x.checked = false); refresh(); }));
    // Largest rooms first until every candidate has a seat (same rule as the server).
    form.querySelector('[data-auto-rooms]')?.addEventListener('click', function () {
        let needed = sum('classes');
        const rooms = boxes('rooms').sort((a, b) => (+b.dataset.size) - (+a.dataset.size));
        rooms.forEach(r => r.checked = false);
        for (const r of rooms) { if (needed <= 0) break; r.checked = true; needed -= +r.dataset.size; }
        refresh();
    });
    refresh();

    // Papers of the day: a new line starts 30 minutes after the previous one ends and lasts as long.
    const list = form.querySelector('[data-papers]');
    if (list) {
        const toMin = t => { const [h, m] = (t || '0:0').split(':').map(Number); return h * 60 + m; };
        const toTime = n => { n = Math.max(0, Math.min(n, 23 * 60 + 59)); return String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0'); };
        const renumber = () => [...list.querySelectorAll('[data-paper]')].forEach((row, i) => {
            row.querySelector('[data-paper-n]').textContent = i + 1;
            row.querySelectorAll('[name^="papers["]').forEach(el => el.name = el.name.replace(/papers\[\d+\]/, 'papers[' + i + ']'));
            row.querySelector('[data-paper-remove]').hidden = list.children.length === 1;
        });
        form.querySelector('[data-paper-add]').addEventListener('click', () => {
            const last = list.lastElementChild, row = last.cloneNode(true);
            const start = toMin(last.querySelector('[name$="[starts_at]"]').value), end = toMin(last.querySelector('[name$="[ends_at]"]').value);
            const next = end + 30;
            row.querySelector('select').value = '';
            row.querySelector('[name$="[starts_at]"]').value = toTime(next);
            row.querySelector('[name$="[ends_at]"]').value = toTime(next + Math.max(end - start, 60));
            list.appendChild(row);
            renumber();
            row.querySelector('select').focus();
        });
        list.addEventListener('click', e => {
            const btn = e.target.closest('[data-paper-remove]');
            if (btn && list.children.length > 1) { btn.closest('[data-paper]').remove(); renumber(); }
        });
        renumber();
    }
})();
</script>
<style>
    .papers-title{margin:16px 0 4px;font-size:15px}
    .papers{display:flex;flex-direction:column;gap:8px;margin-bottom:10px}
    .paper-row{display:grid;grid-template-columns:28px minmax(0,2fr) minmax(0,1fr) minmax(0,1fr) 36px;gap:10px;align-items:end;padding:8px 10px;border:1px solid var(--line);border-radius:8px}
    .paper-n{align-self:center;font-weight:700;color:var(--navy);text-align:center}
    .paper-field{display:flex;flex-direction:column;gap:4px;font-size:13px;font-weight:600;color:var(--navy)}
    .paper-field select,.paper-field input{width:100%}
    .paper-row [data-paper-remove][hidden]{display:none}
    @media(max-width:700px){.paper-row{grid-template-columns:28px 1fr 1fr 36px}.paper-subject{grid-column:2/4}.paper-row .icon-btn{grid-row:1;grid-column:4}}
</style>
@endpush
