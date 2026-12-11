{{--
    Plan by class: tick, for each class, the rooms its students sit in. Every tick seats
    the class at once (other classes do not move) and the room lists below are redrawn.
    Expects $exam and $grid (ExamAllocationService::classRoomGrid()).
--}}
@php($editable = ! $exam->isLocked() && auth()->user()->can('exams.manage'))
<section class="card" id="class-rooms" data-url="{{ route('exams.classes.assign', $exam) }}">
    <header class="card-head">
        <h2><x-icon name="grid" size="17" />{{ __('Classes and rooms') }}</h2>
    </header>
    <div class="card-body">
        @if($grid['rooms'] === [])
            <p class="muted">{{ __('Add the exam rooms first (list below), then tick here the rooms of each class.') }}</p>
        @elseif($grid['classes'] === [])
            <p class="muted">{{ __('No class has enrolled students this year.') }}</p>
        @else
            <p class="muted small">{{ $editable
                ? __('Tick, for each class, the rooms where its students sit. They are seated straight away, in proportion to the free seats, and the attendance lists below are updated. Untick every room to take a class out of the exam.')
                : __('This plan is validated: it can no longer be changed.') }}</p>

            <div class="table-scroll">
                <table class="cr-grid no-stack">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Class') }}</th>
                            @foreach($grid['rooms'] as $room)
                                @php($full = $room['count'] >= $room['capacity'])
                                <th scope="col" class="num">{{ $room['name'] }}<small class="{{ $full ? 'cr-full' : '' }}">{{ $room['count'] }}/{{ $room['capacity'] }} {{ __('seats') }}</small></th>
                            @endforeach
                            <th scope="col" class="num">{{ __('Seated') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($grid['classes'] as $class)
                            @php($complete = $class['in_session'] && $class['seated'] >= $class['students'])
                            <tr class="{{ $class['in_session'] ? 'cr-in' : 'cr-out' }}" data-class="{{ $class['id'] }}">
                                <th scope="row">{{ $class['name'] }}<small>{{ trans_choice(':count student|:count students', $class['students']) }}</small></th>
                                @foreach($grid['rooms'] as $room)
                                    @php($on = in_array($room['id'], $class['rooms'], true))
                                    <td class="num">
                                        <label class="cr-cell {{ $on ? 'on' : '' }}">
                                            <input type="checkbox" name="rooms[]" value="{{ $room['id'] }}" form="cr-form-{{ $class['id'] }}" @checked($on) @disabled(! $editable)
                                                   aria-label="{{ __(':class in :room', ['class' => $class['name'], 'room' => $room['name']]) }}">
                                            <span>{{ $class['seats'][$room['id']] ?? '' }}</span>
                                        </label>
                                    </td>
                                @endforeach
                                <td class="num nowrap">
                                    @if(! $class['in_session'])
                                        <span class="muted">—</span>
                                    @elseif($complete)
                                        <span class="cr-ok">{{ $class['seated'] }}/{{ $class['students'] }}</span>
                                    @else
                                        <span class="cr-missing" title="{{ __('Some students have no seat.') }}">{{ $class['seated'] }}/{{ $class['students'] }}</span>
                                    @endif
                                    @if($editable)
                                        <form id="cr-form-{{ $class['id'] }}" method="POST" action="{{ route('exams.classes.assign', $exam) }}" class="cr-form">
                                            @csrf<input type="hidden" name="class_id" value="{{ $class['id'] }}">
                                            <button class="btn btn-sm cr-apply">{{ __('Apply') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="cr-msg small" role="status" aria-live="polite"></div>

            <h3 class="cr-title">{{ __('Attendance list of each room') }}</h3>
            @foreach($grid['rooms'] as $i => $room)
                <details class="cr-room" data-room="{{ $room['id'] }}" @if($i === 0) open @endif>
                    <summary>
                        <strong>{{ $room['name'] }}</strong>
                        <span class="muted">— {{ $room['count'] }}/{{ $room['capacity'] }}</span>
                        @if($room['mix'])<span class="muted small">· {{ collect($room['mix'])->map(fn ($n, $c) => $c.' : '.$n)->join(', ') }}</span>@endif
                    </summary>
                    @if($room['students'] === [])
                        <p class="muted small">{{ __('Nobody is seated in this room yet.') }}</p>
                    @else
                        <div class="cr-room-actions">
                            <a class="btn btn-sm" href="{{ route('exams.room.pdf', [$room['id'], 'list']) }}" target="_blank" rel="noopener"><x-icon name="file" size="14" />{{ __('List (PDF)') }}</a>
                            <a class="btn btn-sm" href="{{ route('exams.room.pdf', [$room['id'], 'attendance']) }}" target="_blank" rel="noopener"><x-icon name="check" size="14" />{{ __('Attendance sheet (PDF)') }}</a>
                        </div>
                        <table class="cr-list no-stack">
                            <thead><tr><th class="num">{{ __('Seat') }}</th><th>{{ __('Student') }}</th><th>{{ __('Matricule') }}</th><th>{{ __('Class') }}</th></tr></thead>
                            <tbody>
                                @foreach($room['students'] as $s)
                                    <tr><td class="num">{{ $s['seat'] }}</td><td>{{ $s['name'] }}</td><td><code>{{ $s['matricule'] }}</code></td><td>{{ $s['class'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </details>
            @endforeach
        @endif
    </div>
</section>

@once
@push('scripts')
<style>
    .cr-grid th small,.cr-grid td small{display:block;font-weight:400;color:var(--muted);font-size:11.5px;text-transform:none;letter-spacing:0}
    .cr-grid small.cr-full{color:var(--amber)}
    .cr-grid tbody th{text-align:left;font-weight:600;white-space:nowrap}
    .cr-grid tr.cr-out th{color:var(--muted)}
    .cr-cell{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border:1px solid var(--line);border-radius:6px;cursor:pointer;min-width:58px;justify-content:center}
    .cr-cell.on{background:rgba(var(--teal-rgb),.14);border-color:rgba(var(--teal-rgb),.4)}
    .cr-cell input{width:auto;margin:0}
    .cr-cell span{min-width:1.5em;font-variant-numeric:tabular-nums}
    .cr-cell:has(input:disabled){cursor:default;opacity:.8}
    .cr-ok{color:var(--green);font-weight:600}.cr-missing{color:var(--red);font-weight:600}
    .cr-form{display:inline}.cr-js .cr-apply{display:none}
    .cr-msg{min-height:1.4em;margin:8px 0}.cr-msg.err{color:var(--red)}.cr-msg.ok{color:var(--green)}
    #class-rooms.cr-busy{opacity:.6;pointer-events:none}
    .cr-title{margin:18px 0 8px}
    .cr-room{border:1px solid var(--line);border-radius:8px;padding:8px 12px;margin:0 0 8px}
    .cr-room summary{cursor:pointer}
    .cr-room-actions{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
    .cr-list{margin-top:4px}
</style>
<script>
    // Each tick re-seats the class at once; the card is redrawn with the new lists.
    (function () {
        document.documentElement.classList.add('cr-js');
        document.addEventListener('change', async function (e) {
            const box = e.target.closest('#class-rooms input[type=checkbox][form^="cr-form-"]');
            if (!box) return;
            const card = document.getElementById('class-rooms');
            const form = document.getElementById(box.getAttribute('form'));
            const open = [...card.querySelectorAll('details.cr-room[open]')].map((d) => d.dataset.room);
            card.classList.add('cr-busy');
            let res, data = {};
            try {
                res = await fetch(card.dataset.url, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                data = await res.json().catch(() => ({}));
            } catch (err) { res = {ok: false}; }
            if (!res.ok) {
                box.checked = !box.checked;
                card.classList.remove('cr-busy');
                const msg = card.querySelector('.cr-msg');
                msg.textContent = data.message || (data.errors ? Object.values(data.errors)[0][0] : @json(__('The change could not be saved.')));
                msg.className = 'cr-msg small err';
                return;
            }
            card.outerHTML = data.html;
            const fresh = document.getElementById('class-rooms');
            fresh.querySelectorAll('details.cr-room').forEach((d) => { d.open = open.includes(d.dataset.room); });
            const msg = fresh.querySelector('.cr-msg');
            if (msg) { msg.textContent = data.message + ' ' + @json(__('Refresh the page to see the detailed room plan.')); msg.className = 'cr-msg small ok'; }
        });
    })();
</script>
@endpush
@endonce
