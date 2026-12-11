@extends('layouts.app')
@section('title', __('School settings'))
@section('content')
<form method="POST" enctype="multipart/form-data" class="stack">
    @csrf @method('PUT')
    <div class="grid g2">
        <div>
        <x-card :title="__('School information')" icon="building">
            @if($school->logo_path)<img src="{{ asset('storage/'.$school->logo_path) }}" alt="logo" style="max-height:60px;margin-bottom:10px">@endif
            @include('school._identity', ['school' => $school])
        </x-card>
        @include('school._appearance')
        </div>
        <div>
            <x-card :title="__('Matricules')" icon="tag">
                <x-field name="settings[permanent_matricule_format]" :label="__('Permanent matricule format')" :value="$school->setting('permanent_matricule_format')" required />
                <x-field name="settings[annual_matricule_format]" :label="__('Annual matricule format')" :value="$school->setting('annual_matricule_format')" required />
                <p class="hint small muted">{{ __('Tokens: {CODE} school acronym (4 letters max), {INITIALS} first letters of last and first name, {YEAR} first year (2026), {YY} short year (26), {YEAR_NAME} (2026-2027), {SEQ:4} sequence with 4 digits, {RAND:4} 4 random digits.') }}</p>
            </x-card>
            <x-card :title="__('Grading rules')" icon="award">
                <x-select name="settings[absence_rule]" :label="__('Unjustified absence')" :options="['exclude' => __('Not counted in the average'), 'zero' => __('Counted as zero')]" :value="$school->setting('absence_rule')" />
                <x-field name="settings[pass_mark]" type="number" step="0.01" :label="__('Pass mark (on the grading scale)')" :value="$school->setting('pass_mark')" required />
                <x-select name="settings[ranking]" :label="__('Ranking method')" :options="['competition' => __('Standard (1, 2, 2, 4)'), 'dense' => __('Dense (1, 2, 2, 3)')]" :value="$school->setting('ranking')" />
                <x-field name="settings[average_decimals]" type="number" :label="__('Decimals in averages')" :value="$school->setting('average_decimals')" required />
            </x-card>
            <x-card :title="__('Finance')" icon="wallet">
                <div class="form-grid">
                    <x-field name="settings[invoice_prefix]" :label="__('Invoice prefix')" :value="$school->setting('invoice_prefix')" required />
                    <x-field name="settings[receipt_prefix]" :label="__('Receipt prefix')" :value="$school->setting('receipt_prefix')" required />
                </div>
            </x-card>
            <x-card :title="__('Higher education')" icon="book">
                <label class="check"><input type="hidden" name="settings[credit_system]" value="0"><input type="checkbox" name="settings[credit_system]" value="1" @checked($school->setting('credit_system'))> {{ __('Use teaching units and ECTS credits') }}</label>
                <label class="check"><input type="hidden" name="settings[ue_compensation]" value="0"><input type="checkbox" name="settings[ue_compensation]" value="1" @checked($school->setting('ue_compensation'))> {{ __('Compensation between teaching units') }}</label>
                <x-field name="settings[progression_credits_percent]" type="number" step="1" :label="__('Share of the credits needed to progress (%)')" :value="$school->setting('progression_credits_percent')" required />
            </x-card>
            <x-card :title="__('Notifications & documents')" icon="bell">
                <label class="check"><input type="hidden" name="settings[notify_mail]" value="0"><input type="checkbox" name="settings[notify_mail]" value="1" @checked($school->setting('notify_mail'))> {{ __('Send notifications by e-mail') }}</label>
                <label class="check"><input type="hidden" name="settings[notify_sms]" value="0"><input type="checkbox" name="settings[notify_sms]" value="1" @checked($school->setting('notify_sms'))> {{ __('Send notifications by SMS') }}</label>
                <x-field name="settings[export_retention_days]" type="number" :label="__('Keep generated documents (days)')" :value="$school->setting('export_retention_days')" required />
            </x-card>
        </div>
    </div>
    <x-form-actions :cancel="route('dashboard')" />
</form>
@endsection
