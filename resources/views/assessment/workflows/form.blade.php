@extends('layouts.app')
@section('title', $workflow->exists ? __('Edit the rule').' — '.$workflow->name : __('New calculation rule'))
@section('subtitle', $workflow->exists ? __('Saving creates version :v; averages already computed keep their version.', ['v' => $workflow->version + 1]) : __('Choose who the rule is for, then the share of each kind of mark.'))
@section('content')
<form method="POST" action="{{ $workflow->exists ? route('workflows.update', $workflow) : route('workflows.store') }}" id="rule-form">
    @csrf @if($workflow->exists) @method('PUT') @endif
    <div class="grid g2">
        <x-card :title="'1 · '.__('Who is it for?')" icon="layers">
            <x-field name="name" :label="__('Name of the rule')" :value="$workflow->name" :placeholder="__('e.g. Standard rule, Mathematics in Grade 10')" required />
            <p class="small muted" style="margin:4px 0 10px">{{ __('Leave everything on "All" for the rule of the whole school. Choose a class or a subject only for an exception.') }}</p>
            <div class="form-grid">
                <x-select name="academic_year_id" :label="__('Academic year')" :placeholder="__('All years')" :options="$years->pluck('name', 'id')" :value="$workflow->academic_year_id" />
                <x-select name="educational_level_id" :label="__('Level')" :placeholder="__('All levels')" :options="$levels->pluck('name', 'id')" :value="$workflow->educational_level_id" />
                <x-select name="class_id" :label="__('Class')" :placeholder="__('All classes')" :options="$classes->pluck('name', 'id')" :value="$workflow->class_id" />
                <x-select name="subject_id" :label="__('Subject')" :placeholder="__('All subjects')" :options="$subjects->pluck('name', 'id')" :value="$workflow->subject_id" />
            </div>
        </x-card>
        <x-card :title="'2 · '.__('Share of each kind of mark')" icon="flow">
            <p class="small muted" style="margin:0 0 10px">{{ __('Give each kind of mark its percentage. The total must be 100 %. One kind alone at 100 % is allowed.') }}</p>
            @php($steps = old('steps', $workflow->exists ? $workflow->steps->map(fn ($s) => ['category_id' => $s->assessment_category_id, 'weight' => $s->weight + 0])->all() : $categories->map(fn ($c) => ['category_id' => $c->id, 'weight' => $c->default_weight + 0])->all()))
            <div class="rule-steps">
                @for($i = 0; $i < max(4, count($steps) + 1); $i++)
                    <div class="rule-step">
                        <select name="steps[{{ $i }}][category_id]" aria-label="{{ __('Kind of mark :n', ['n' => $i + 1]) }}"><option value="">—</option>
                            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(($steps[$i]['category_id'] ?? null) == $c->id)>{{ $c->label() }}</option>@endforeach
                        </select>
                        <label class="rule-weight"><input type="number" step="0.01" min="0" max="100" name="steps[{{ $i }}][weight]" value="{{ $steps[$i]['weight'] ?? '' }}" aria-label="{{ __('Share (%)') }}"><span>%</span></label>
                    </div>
                @endfor
            </div>
            <div class="rule-total" data-total aria-live="polite"
                 data-ok="{{ __('Total: 100 % — the rule is complete.') }}" data-ko="{{ __('Total: :n % — it must be 100 %.') }}"></div>
        </x-card>
    </div>
    <x-form-actions :cancel="$workflow->exists ? route('workflows.show', $workflow) : route('workflows.index')" />
</form>
@endsection

@push('scripts')
<style>
    .rule-steps{display:flex;flex-direction:column;gap:8px}
    .rule-step{display:grid;grid-template-columns:minmax(0,1fr) 110px;gap:10px}
    .rule-weight{display:flex;align-items:center;gap:6px}
    .rule-weight input{width:100%}
    .rule-total{margin-top:12px;font-weight:600;font-variant-numeric:tabular-nums}
    .rule-total.ok{color:var(--green)}.rule-total.ko{color:var(--red)}
</style>
<script>
(function () {
    const form = document.getElementById('rule-form'), out = form.querySelector('[data-total]');
    function refresh() {
        let total = 0;
        form.querySelectorAll('.rule-step').forEach(row => {
            if (row.querySelector('select').value) total += parseFloat(row.querySelector('input').value) || 0;
        });
        total = Math.round(total * 100) / 100;
        const ok = Math.abs(total - 100) < 0.01;
        out.textContent = ok ? out.dataset.ok : out.dataset.ko.replace(':n', String(total).replace('.', ','));
        out.className = 'rule-total ' + (ok ? 'ok' : 'ko');
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
