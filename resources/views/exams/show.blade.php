@extends('layouts.app')
@section('title', $exam->name)
@section('subtitle', $exam->held_on->format('d/m/Y').' · '.$exam->timeRange().' · '.$exam->classes->pluck('name')->join(', ').($exam->subjects->isNotEmpty() ? ' · '.$exam->subjects->pluck('name')->join(', ') : ''))
@section('actions')
    {!! status_badge($exam->status) !!}
    <a class="btn btn-ghost" href="{{ route('exams.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Examinations') }}</a>
    @can('exams.manage')@unless($exam->isLocked())<a class="btn" href="{{ route('exams.edit', $exam) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endunless @endcan
@endsection
@section('content')
@php($missing = $candidateCount - $capacity)
<div class="stats">
    <x-stat :label="__('Candidates')" :value="$candidateCount" icon="users" tone="blue" />
    <x-stat :label="__('Seats in :n room(s)', ['n' => $rooms->count()])" :value="$capacity" icon="door" :tone="$missing > 0 ? 'red' : 'teal'" />
    <x-stat :label="__('Seated students')" :value="$exam->allocations()->count()" icon="check" tone="navy" />
    <x-stat :label="__('Allocation method')" :value="__('enums.method.'.$exam->allocation_method)" icon="layers" tone="gold" />
</div>
@if($missing > 0)<div class="alert alert-error">{{ __('Insufficient room capacity: :students students for :capacity seats (:missing missing).', ['students' => $candidateCount, 'capacity' => $capacity, 'missing' => $missing]) }}
    @can('exams.manage')@unless($exam->isLocked())<form method="POST" action="{{ route('exams.rooms.suggest', $exam) }}" style="display:inline">@csrf<button class="btn btn-sm"><x-icon name="door" size="14" />{{ __('Choose the rooms automatically') }}</button></form>@endunless @endcan
</div>@endif
@if($gaps['unseated']->isNotEmpty() || $gaps['stale']->isNotEmpty())
<div class="alert {{ $exam->isLocked() ? 'alert-error' : 'alert-info' }}">
    @if($gaps['unseated']->isNotEmpty())<div><strong>{{ __(':n student(s) without a seat', ['n' => $gaps['unseated']->count()]) }}</strong> : {{ $gaps['unseated']->map(fn ($e) => $e->student->full_name)->join(', ') }}</div>@endif
    @if($gaps['stale']->isNotEmpty())<div><strong>{{ __(':n seated student(s) no longer enrolled', ['n' => $gaps['stale']->count()]) }}</strong> : {{ $gaps['stale']->map(fn ($a) => $a->student->full_name.' ('.$a->room->classroom->name.')')->join(', ') }}</div>@endif
    <div class="small">{{ $exam->isLocked() ? __('The plan is validated and is no longer updated automatically: unlock it to apply the changes.') : __('Add a room: the students without a seat will be placed automatically.') }}</div>
</div>
@endif

@include('exams._class_rooms', ['grid' => app(\App\Application\Examination\ExamAllocationService::class)->classRoomGrid($exam)])

<div class="grid g2">
    <x-table :title="__('Exam rooms')" icon="door" :count="$rooms->count()">
        <x-slot:head><th>{{ __('Room') }}</th><th class="num">{{ __('Capacity') }}</th><th>{{ __('Supervisor') }}</th><th class="num">{{ __('Seated') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @foreach($rooms as $r)
            <tr><td><a href="{{ route('exams.room', $r) }}"><strong>{{ $r->classroom->name }}</strong></a></td>
                @can('exams.manage')
                <td colspan="2"><form method="POST" action="{{ route('exams.rooms.update', $r) }}" class="inline-form">@csrf @method('PUT')
                    <input type="number" name="capacity" value="{{ $r->capacity }}" style="width:70px;flex:0 0 auto;min-width:0" @disabled($exam->isLocked())>
                    <select name="supervisor_id" style="width:170px"><option value="">—</option>@foreach($supervisors as $s)<option value="{{ $s->id }}" @selected($r->supervisor_id === $s->id)>{{ $s->full_name }}</option>@endforeach</select>
                    <button class="btn btn-sm" title="{{ __('Save') }}"><x-icon name="check" size="15" /></button></form></td>
                @else
                <td class="num">{{ $r->capacity }}</td><td>{{ $r->supervisor?->full_name }}</td>
                @endcan
                <td class="num">{{ $r->allocations_count }}</td>
                <x-row-actions>
                    <a class="btn btn-sm" href="{{ route('exams.room.pdf', [$r, 'list']) }}"><x-icon name="print" size="15" />{{ __('List') }}</a>
                    <a class="btn btn-sm" href="{{ route('exams.room.pdf', [$r, 'attendance']) }}"><x-icon name="print" size="15" />{{ __('Signature sheet') }}</a>
                    @can('exams.manage')@unless($exam->isLocked())<form method="POST" action="{{ route('exams.rooms.destroy', $r) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" size="15" /></button></form>@endunless @endcan
                </x-row-actions></tr>
        @endforeach
        @can('exams.manage')@unless($exam->isLocked())
        <x-slot:footer>
            @if($classrooms->isNotEmpty())
            <form method="POST" action="{{ route('exams.rooms.store', $exam) }}">@csrf
                <label>{{ __('Add rooms') }}</label>
                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:8px">
                    @foreach($classrooms as $c)<label class="check"><input type="checkbox" name="classroom_ids[]" value="{{ $c->id }}"> {{ $c->name }} ({{ $c->examCapacity() }})</label>@endforeach
                </div>
                <button class="btn btn-sm"><x-icon name="plus" size="15" />{{ __('Add') }}</button>
            </form>
            <form method="POST" action="{{ route('exams.rooms.suggest', $exam) }}" style="margin-top:8px">@csrf<button class="btn btn-sm btn-ghost"><x-icon name="layers" size="15" />{{ __('Choose the rooms automatically') }}</button></form>
            @else <p class="small muted">{{ __('All rooms are used.') }} <a href="{{ route('classrooms.index') }}">{{ __('Manage rooms') }}</a></p> @endif
        </x-slot:footer>
        @endunless @endcan
    </x-table>

    <x-card :title="__('Automatic allocation')" icon="layers">
        <p class="small">{{ __('Candidates per class') }}: @foreach($exam->classes as $c){{ $c->name }} ({{ $byClass[$c->id] ?? 0 }})@if(! $loop->last), @endif @endforeach</p>
        @can('exams.manage')@unless($exam->isLocked())
        <form method="POST" action="{{ route('exams.allocate', $exam) }}" class="inline">@csrf
            <x-select name="method" :label="__('Method')" :options="collect($methods)->mapWithKeys(fn ($m) => [$m => __('enums.method.'.$m)])" :value="$exam->allocation_method" />
            <x-field name="seed" type="number" :label="__('Seed (optional)')" :hint="__('Same seed = same allocation')" />
            <button class="btn btn-primary" @disabled($missing > 0 || $rooms->isEmpty()) data-confirm="{{ $exam->allocated_at ? __('The current allocation will be replaced. Continue?') : '' }}">{{ __('Allocate students') }}</button>
        </form>
        @endunless @endcan
        @if($exam->allocated_at)
            <p class="small muted" style="margin-top:10px">{{ __('Generated on :d by :u — method :m, seed :s', ['d' => $exam->allocated_at->format('d/m/Y H:i'), 'u' => $exam->allocator?->name, 'm' => __('enums.method.'.$exam->allocation_method), 's' => $exam->allocation_seed]) }}</p>
            <h3>{{ __('Class mix per room') }}</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>{{ __('Room') }}</th>@foreach($exam->classes as $c)<th class="num">{{ $c->name }}</th>@endforeach<th class="num">{{ __('Total') }}</th></tr></thead>
                <tbody>
                @foreach($rooms as $r)
                    <tr><td>{{ $r->classroom->name }}</td>@foreach($exam->classes as $c)<td class="num" data-mix="{{ $r->id }}-{{ $c->id }}">{{ $mix[$r->id][$c->id] ?? 0 }}</td>@endforeach<td class="num"><strong data-total="{{ $r->id }}">{{ $r->allocations_count }}</strong></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="actions" style="margin-top:12px">
                @can('exams.manage')
                    @if($exam->status === 'allocated')
                        <form method="POST" action="{{ route('exams.validate', $exam) }}">@csrf<button class="btn btn-success" data-confirm="{{ __('Validate the allocation? It will be locked.') }}"><x-icon name="check" size="16" />{{ __('Validate the allocation') }}</button></form>
                    @endif
                @endcan
                <form method="POST" action="{{ route('exams.pdf', [$exam, 'general']) }}">@csrf<button class="btn"><x-icon name="print" size="16" />{{ __('General allocation list') }} (PDF)</button></form>
                <form method="POST" action="{{ route('exams.pdf', [$exam, 'absents']) }}">@csrf<button class="btn"><x-icon name="print" size="16" />{{ __('Absentees') }} (PDF)</button></form>
                <form method="POST" action="{{ route('exams.pdf', [$exam, 'report']) }}">@csrf<button class="btn"><x-icon name="print" size="16" />{{ __('Supervision report') }} (PDF)</button></form>
            </div>
        @endif
    </x-card>
</div>

@if($exam->allocated_at)
@php($editable = auth()->user()->can('exams.manage') && ! $exam->isLocked())
<x-card :title="__('Room plan')" icon="grid">
    <x-slot:actions><input type="search" id="plan-search" placeholder="{{ __('Find a student…') }}" style="width:220px"></x-slot:actions>
    <div class="plan-legend">
        @foreach($exam->classes as $c)<span class="plan-chip cls-{{ $colors[$c->id] }}">{{ $c->name }}</span>@endforeach
        <span class="small muted">{{ $editable ? __('Drag a student (or tap him, then tap the destination) onto a room to move him, or onto another student to exchange their seats. The plan follows enrolments by itself until it is validated.') : __('The plan is locked.') }}</span>
    </div>
    <div id="plan-message" class="small" role="status"></div>
    <div class="plan-board" data-editable="{{ $editable ? 1 : 0 }}" data-move="{{ route('exams.move', '__ID__') }}" data-swap="{{ route('exams.swap', '__ID__') }}">
    @foreach($rooms as $r)
        <section class="plan-room" data-room="{{ $r->id }}">
            <header><a href="{{ route('exams.room', $r) }}"><strong>{{ $r->classroom->name }}</strong></a>
                <span class="plan-count"><span data-count="{{ $r->id }}">{{ $r->allocations_count }}</span>/{{ $r->capacity }}</span></header>
            <ol class="plan-seats">
                @foreach($allocations->get($r->id, collect())->sortBy('seat_number') as $a)
                    <li class="plan-seat cls-{{ $colors[$a->class_id] ?? 0 }}" data-id="{{ $a->id }}" data-search="{{ mb_strtolower($a->student->full_name.' '.$a->student->matricule) }}" @if($editable) draggable="true" @endif title="{{ $a->schoolClass->name }}">
                        <span class="seat-no">{{ $a->seat_number }}</span><span class="seat-name">{{ $a->student->full_name }}</span><span class="seat-class">{{ $a->schoolClass->name }}</span>
                        @if($editable)
                        <form method="POST" action="{{ route('exams.move', $a) }}" class="seat-move">@csrf
                            <select name="exam_room_id" aria-label="{{ __('Move to') }}">@foreach($rooms->where('id', '!=', $r->id) as $o)<option value="{{ $o->id }}">→ {{ $o->classroom->name }}</option>@endforeach</select>
                            <button class="btn btn-sm">↷</button></form>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endforeach
    </div>
</x-card>
@push('scripts')
<script>
(function () {
    const board = document.querySelector('.plan-board');
    if (!board) return;
    const token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
    const msg = document.getElementById('plan-message');
    const say = (text, error) => { msg.textContent = text; msg.className = 'small ' + (error ? 'text-danger' : 'text-success'); };

    document.getElementById('plan-search').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        board.querySelectorAll('.plan-seat').forEach(el => {
            el.classList.toggle('plan-hit', q !== '' && el.dataset.search.includes(q));
            el.classList.toggle('plan-dim', q !== '' && !el.dataset.search.includes(q));
        });
        const hit = board.querySelector('.plan-hit');
        if (hit) hit.scrollIntoView({block: 'nearest'});
    });

    if (board.dataset.editable !== '1') return;
    board.classList.add('js');
    let dragged = null;

    async function send(url, body) {
        const res = await fetch(url, {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify(body)});
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || res.statusText);
        return data;
    }

    function apply(rooms) {
        for (const [roomId, st] of Object.entries(rooms)) {
            const list = board.querySelector(`[data-room="${roomId}"] .plan-seats`);
            st.seats.forEach(([id, seat]) => {
                const el = board.querySelector(`.plan-seat[data-id="${id}"]`);
                if (!el) return;
                el.querySelector('.seat-no').textContent = seat;
                list.appendChild(el);
            });
            document.querySelector(`[data-count="${roomId}"]`).textContent = st.count;
            const total = document.querySelector(`[data-total="${roomId}"]`);
            if (total) total.textContent = st.count;
            document.querySelectorAll(`[data-mix^="${roomId}-"]`).forEach(td => {
                td.textContent = st.mix[td.dataset.mix.split('-')[1]] || 0;
            });
        }
    }

    board.addEventListener('dragstart', e => {
        dragged = e.target.closest('.plan-seat');
        if (!dragged) return;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', dragged.dataset.id);
        dragged.classList.add('dragging');
    });
    board.addEventListener('dragend', () => { dragged?.classList.remove('dragging'); board.querySelectorAll('.drop-over').forEach(el => el.classList.remove('drop-over')); });
    board.addEventListener('dragover', e => {
        const target = e.target.closest('.plan-seat, .plan-room');
        if (!dragged || !target || target === dragged) return;
        e.preventDefault();
        board.querySelectorAll('.drop-over').forEach(el => el.classList.remove('drop-over'));
        target.classList.add('drop-over');
    });
    board.addEventListener('drop', async e => {
        e.preventDefault();
        if (!dragged) return;
        const seat = e.target.closest('.plan-seat');
        const room = e.target.closest('.plan-room');
        board.querySelectorAll('.drop-over').forEach(el => el.classList.remove('drop-over'));
        try {
            let data;
            if (seat && seat !== dragged) {
                data = await send(board.dataset.swap.replace('__ID__', dragged.dataset.id), {with: seat.dataset.id});
            } else if (room && room !== dragged.closest('.plan-room')) {
                data = await send(board.dataset.move.replace('__ID__', dragged.dataset.id), {exam_room_id: room.dataset.room});
            } else {
                return;
            }
            apply(data.rooms);
            say(data.message, false);
        } catch (err) {
            say(err.message, true);
        }
    });

    // Touch screens (no drag & drop): tap a student, then tap a room or another student.
    let picked = null;
    const pick = el => { picked?.classList.remove('picked'); picked = el; el?.classList.add('picked'); };
    board.addEventListener('click', async e => {
        if (e.target.closest('a, button, select, form')) return;
        const seat = e.target.closest('.plan-seat');
        const room = e.target.closest('.plan-room');
        if (!picked) {
            if (seat) { pick(seat); say(@json(__('Now tap a room or another student.')), false); }
            return;
        }
        const from = picked;
        if (seat === from) { pick(null); say('', false); return; }
        pick(null);
        try {
            let data;
            if (seat) {
                data = await send(board.dataset.swap.replace('__ID__', from.dataset.id), {with: seat.dataset.id});
            } else if (room && room !== from.closest('.plan-room')) {
                data = await send(board.dataset.move.replace('__ID__', from.dataset.id), {exam_room_id: room.dataset.room});
            } else {
                say('', false);
                return;
            }
            apply(data.rooms);
            say(data.message, false);
        } catch (err) {
            say(err.message, true);
        }
    });
})();
</script>
@endpush
@endif
@include('partials.lifecycle', ['subject' => $exam, 'type' => 'exam_session'])
@endsection
