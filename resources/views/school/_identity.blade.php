<x-field name="name" :label="__('Official name')" :value="$school->name" required />
<div class="form-grid">
    @if($withCode ?? false)
        <x-field name="code" :label="__('Code')" :value="$school->code" required :hint="__('Short code used in matricules, e.g. TSS')" />
        <x-select name="type" :label="__('School type')" :options="collect(\App\Domain\School\Models\School::TYPES)->mapWithKeys(fn ($t) => [$t => __('enums.school_type.'.$t)])" :value="$school->type" />
    @endif
    <x-field name="phone" :label="__('Phone')" :value="$school->phone" />
    <x-field name="email" type="email" :label="__('Email')" :value="$school->email" />
    <x-field name="country" :label="__('Country')" :value="$school->country" />
    <x-field name="city" :label="__('City')" :value="$school->city" />
    <x-field name="founded_year" type="number" :label="__('Year founded')" :value="$school->founded_year" />
    <x-select name="default_locale" :label="__('Default language')" :options="config('siges.locales')" :value="$school->default_locale" />
    <x-field name="timezone" :label="__('Time zone')" :value="$school->timezone" required />
    <x-field name="currency" :label="__('Currency')" :value="$school->currency" required />
    <x-field name="grading_scale" type="number" step="0.01" :label="__('Default grading scale (marks out of)')" :value="$school->grading_scale" required />
    <x-field name="logo" type="file" :label="__('Logo')" accept="image/*" />
</div>
<x-field name="address" :label="__('Address')" :value="$school->address" />
<x-field name="administrative_info" type="textarea" :label="__('Administrative information')" :value="$school->administrative_info" />
