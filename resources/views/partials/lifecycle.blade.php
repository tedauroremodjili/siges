{{--
    Steps and status of a record, in plain words: where it stands in its workflow, what its
    status means, what the user can do next and what each action does, then the history.
    Needs $subject (HasLifecycle) and $type (morph alias). Explanations: WorkflowGuide.
--}}
@php
    use App\Domain\Shared\Lifecycle\WorkflowGuide;
    $transitions = $subject->transitionsFor(auth()->user());
    $history = $subject->statusHistory()->with('user')->limit($limit ?? 15)->get();
    $path = WorkflowGuide::path($type);
    $states = $path ?? array_keys($subject::LIFECYCLE);
    $current = $subject->status;
    $position = $path ? array_search($current, $path, true) : false;
    $meaning = WorkflowGuide::meaning($type, $current);
    $auto = WorkflowGuide::auto($type);
@endphp
<x-card :title="__('Steps and status')" icon="flow" class="workflow">
    @if($path)
        <ol class="wf-steps" aria-label="{{ __('Steps') }}">
            @foreach($path as $i => $step)
                @php($state = $position === false ? 'wf-todo' : ($i < $position ? 'wf-done' : ($i === $position ? 'wf-current' : 'wf-todo')))
                <li class="wf-step {{ $state }}" @if($state === 'wf-current') aria-current="step" @endif>
                    <span class="wf-dot">@if($state === 'wf-done')<x-icon name="check" size="14" />@else{{ $i + 1 }}@endif</span>
                    <span class="wf-label">{{ $subject::statusLabel($step) }}</span>
                </li>
            @endforeach
        </ol>
    @else
        <ul class="wf-states" aria-label="{{ __('Possible statuses') }}">
            @foreach($states as $state)
                <li class="{{ $state === $current ? 'wf-current' : '' }}" @if($state === $current) aria-current="true" @endif>{{ $subject::statusLabel($state) }}</li>
            @endforeach
        </ul>
    @endif

    <div class="wf-now">
        <div>{{ __('Current status') }} : {!! status_badge($current) !!}
            @if($path && $position === false)<span class="muted small">· {{ __('outside the usual steps') }}</span>@endif</div>
        @if($meaning)<p>{{ $meaning }}</p>@endif
        @if($auto)<p class="small muted">{{ $auto }}</p>@endif
    </div>

    @if(count($transitions))
        <h3 class="wf-title">{{ __('What you can do now') }}</h3>
        <div class="wf-actions">
            @foreach($transitions as $to)
                @php([$label, $effect] = WorkflowGuide::action($type, $current, $to, __('Change to ":status"', ['status' => $subject::statusLabel($to)])))
                @php($forward = $path && $position !== false && array_search($to, $path, true) > $position)
                <form method="POST" action="{{ route('lifecycle.transition', [$type, $subject->getKey()]) }}" class="wf-action">
                    @csrf
                    <input type="hidden" name="to" value="{{ $to }}">
                    <div class="wf-action-text">
                        <strong>{{ $label }}</strong>
                        <span class="small muted">{{ $effect ?? __('The status becomes ":status".', ['status' => $subject::statusLabel($to)]) }}</span>
                        @if($subject->reasonRequiredFor($to))
                            <input name="reason" required maxlength="1000" placeholder="{{ __('Reason (required)') }}" aria-label="{{ __('Reason') }}">
                        @endif
                    </div>
                    <button class="btn btn-sm {{ $forward ? 'btn-primary' : '' }}" data-confirm="{{ $label }} ? {{ $effect }}"><x-icon name="arrow-right" size="14" />{{ $label }}</button>
                </form>
            @endforeach
        </div>
    @elseif($subject->isFinal())
        <p class="muted small">{{ __('Last step: no further action is possible.') }}</p>
    @else
        <p class="muted small">{{ __('No action is available to you at this step.') }}</p>
    @endif

    <details class="wf-history">
        <summary>{{ __('History') }} <span class="muted">({{ $history->count() }})</span></summary>
        @if($history->isNotEmpty())
            <ol class="timeline small">
                @foreach($history as $h)
                    <li><span class="muted">{{ $h->created_at->format('d/m/Y H:i') }}</span>
                        {{ $subject::statusLabel($h->from_status) }} → <strong>{{ $subject::statusLabel($h->to_status) }}</strong>
                        @if($h->user)<span class="muted">· {{ $h->user->name }}</span>@endif
                        @if($h->reason)<br><em>{{ $h->reason }}</em>@endif</li>
                @endforeach
            </ol>
        @else
            <p class="muted small">{{ __('No status change recorded yet.') }}</p>
        @endif
    </details>
</x-card>
