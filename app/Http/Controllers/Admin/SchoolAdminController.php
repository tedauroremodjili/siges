<?php

namespace App\Http\Controllers\Admin;

use App\Application\Platform\SchoolSupervision;
use App\Application\School\SchoolProvisioner;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\School\Modules\ModuleCatalogue;
use App\Domain\Student\Models\Student;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Super Administrator: create, edit and (de)activate schools, choose their modules and promoters. */
class SchoolAdminController extends Controller
{
    public function index()
    {
        $schools = School::withCount('users')->orderBy('name')->get();
        $students = Student::withoutGlobalScopes()->selectRaw('school_id, count(*) as c')->groupBy('school_id')->pluck('c', 'school_id');

        $activity = \App\Domain\Shared\Models\AuditLog::whereNotNull('school_id')->selectRaw('school_id, max(created_at) as last')->groupBy('school_id')->pluck('last', 'school_id');

        return view('admin.schools.index', compact('schools', 'students', 'activity'));
    }

    /** Read-only supervision of what the school does in SIGES. */
    public function show(School $school, SchoolSupervision $supervision)
    {
        return view('admin.schools.show', ['school' => $school, 'o' => $supervision->overview($school), 'window' => SchoolSupervision::WINDOW]);
    }

    public function create()
    {
        return view('admin.schools.form', ['school' => new School(['default_locale' => 'en', 'grading_scale' => 20, 'currency' => 'XAF', 'timezone' => 'Africa/Douala', 'type' => 'secondary'])]);
    }

    public function store(Request $request, SchoolProvisioner $provisioner, AuditLogger $audit)
    {
        $data = $this->validated($request);
        $admin = $request->validate([
            'admin_name' => ['required', 'string', 'max:160'],
            'admin_email' => ['required', 'email', 'unique:users,email'],
            'admin_password' => ['required', Password::min(8)],
        ]);
        $data['logo_path'] = $request->file('logo')?->store('logos', 'public');

        $school = $provisioner->create($data, ['name' => $admin['admin_name'], 'email' => $admin['admin_email'], 'password' => $admin['admin_password']]);
        $school->setEnabledModules($this->modules($request) ?? ModuleCatalogue::keys());
        $school->save();
        $audit->log('school.created', $school, ['modules' => $school->enabledModules()]);

        return redirect()->route('admin.schools.index')->with('success', __('School created.'));
    }

    public function edit(School $school)
    {
        $admins = User::where('school_id', $school->id)->whereHas('roles', fn ($q) => $q->withoutGlobalScopes()->where('key', 'promoter'))->get();

        return view('admin.schools.form', compact('school', 'admins'));
    }

    public function update(Request $request, School $school, AuditLogger $audit)
    {
        $data = $this->validated($request, $school);
        $before = $school->enabledModules();
        if ($request->hasFile('logo')) {
            if ($school->logo_path) {
                Storage::disk('public')->delete($school->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        $school->fill($data);
        if (($modules = $this->modules($request)) !== null) {
            $school->setEnabledModules($modules);
        }
        $school->save();

        $after = $school->enabledModules();
        if ($before !== $after) {
            $audit->log('school.modules_updated', $school, [
                'enabled' => array_values(array_diff($after, $before)),
                'disabled' => array_values(array_diff($before, $after)),
            ]);
        }

        return back()->with('success', __('Saved.'));
    }

    /** @return list<string>|null modules ticked on the form (core modules and requirements are added by the model); null when not sent. */
    private function modules(Request $request): ?array
    {
        if (! $request->has('modules')) {
            return null;
        }
        $request->validate([
            'modules' => ['array'],
            'modules.*' => ['string', Rule::in(ModuleCatalogue::keys())],
        ]);

        return $request->input('modules', []);
    }

    public function toggle(School $school, AuditLogger $audit)
    {
        $school->update(['is_active' => ! $school->is_active]);
        $audit->log($school->is_active ? 'school.activated' : 'school.deactivated', $school);

        return back()->with('success', __('Saved.'));
    }

    public function addAdmin(Request $request, School $school, SchoolProvisioner $provisioner)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);
        $user = User::create($data + ['school_id' => $school->id, 'locale' => $school->default_locale]);
        $user->roles()->attach($provisioner->roleId($school, 'promoter'));

        return back()->with('success', __('Promoter added.'));
    }

    private function validated(Request $request, ?School $school = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('schools', 'code')->ignore($school?->id)],
            'type' => ['required', Rule::in(School::TYPES)],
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
        ]);
        unset($data['logo']);
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
