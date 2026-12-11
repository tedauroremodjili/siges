<?php

namespace App\Http\Controllers\School;

use App\Domain\School\Branding\Theme;
use App\Http\Controllers\Controller;
use App\Infrastructure\Branding\LogoPalette;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit(LogoPalette $logoPalette)
    {
        $school = $this->school();
        $palette = $logoPalette->fromStorage($school->logo_path);

        return view('school.settings', [
            'school' => $school,
            'theme' => Theme::for($school),
            'palette' => $palette,
            'suggested' => $palette ? Theme::fromPalette($palette) : null,
        ]);
    }

    public function update(Request $request, AuditLogger $audit, LogoPalette $logoPalette)
    {
        $school = $this->school();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'country' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'founded_year' => ['nullable', 'integer', 'between:1800,2100'],
            'administrative_info' => ['nullable', 'string', 'max:2000'],
            'default_locale' => ['required', Rule::in(array_keys(config('siges.locales')))],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'string', 'max:8'],
            'grading_scale' => ['required', 'numeric', 'min:1', 'max:1000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'settings.permanent_matricule_format' => ['required', 'string', 'max:60', 'regex:/\{(SEQ|RAND)(:\d+)?\}/'],
            'settings.annual_matricule_format' => ['required', 'string', 'max:60', 'regex:/\{(SEQ|RAND)(:\d+)?\}/'],
            'settings.absence_rule' => ['required', Rule::in(['exclude', 'zero'])],
            'settings.pass_mark' => ['required', 'numeric', 'min:0'],
            'settings.ranking' => ['required', Rule::in(['competition', 'dense'])],
            'settings.average_decimals' => ['required', 'integer', 'between:0,3'],
            'settings.invoice_prefix' => ['required', 'alpha_dash', 'max:10'],
            'settings.receipt_prefix' => ['required', 'alpha_dash', 'max:10'],
            'settings.credit_system' => ['boolean'],
            'settings.ue_compensation' => ['boolean'],
            'settings.progression_credits_percent' => ['required', 'numeric', 'between:0,100'],
            'settings.notify_mail' => ['boolean'],
            'settings.notify_sms' => ['boolean'],
            'settings.export_retention_days' => ['required', 'integer', 'between:1,365'],
            'appearance.primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.sidebar' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.highlight' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.mode' => ['nullable', Rule::in(['custom', 'logo', 'default'])],
        ]);
        foreach (['credit_system', 'ue_compensation', 'notify_mail', 'notify_sms'] as $flag) {
            $data['settings'][$flag] = $request->boolean("settings.$flag");
        }
        if ($request->hasFile('logo')) {
            if ($school->logo_path) {
                Storage::disk('public')->delete($school->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        unset($data['logo'], $data['appearance']);
        $data['settings']['appearance'] = $this->appearance($request, $data['logo_path'] ?? $school->logo_path, $logoPalette, $request->hasFile('logo'));
        $data['settings'] = array_merge($school->settings ?? [], $data['settings']);
        $school->update($data);
        $audit->log('school.settings_updated', $school);

        return back()->with('success', __('Saved.'));
    }

    /**
     * Mode "custom": the colours picked on the form; "logo": rebuilt from the logo's
     * colours; "default": SIGES colours. With "follow_logo" ticked, uploading a new
     * logo rebuilds the colours from it as well.
     */
    private function appearance(Request $request, ?string $logoPath, LogoPalette $logoPalette, bool $newLogo): array
    {
        $input = $request->input('appearance', []);
        $mode = $input['mode'] ?? 'custom';
        $showLogo = $request->boolean('appearance.show_logo', true);
        $followLogo = $request->boolean('appearance.follow_logo');

        if ($mode === 'logo' || ($newLogo && $followLogo)) {
            $theme = Theme::fromPalette($logoPalette->fromStorage($logoPath), $showLogo);
        } elseif ($mode === 'default') {
            $theme = new Theme(showLogo: $showLogo);
        } else {
            $theme = Theme::fromArray(['show_logo' => $showLogo] + $input);
        }

        return $theme->toArray() + ['follow_logo' => $followLogo];
    }
}
