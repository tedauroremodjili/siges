<?php

namespace App\Http\Controllers\School;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\School\Modules\ModuleCatalogue;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The promoter configures his school's roles and their permissions, module by module.
 * The promoter role itself is locked: it always holds every permission of the school.
 * Only the modules enabled for the school can be edited; the permissions a role
 * holds in a disabled module are kept untouched (they apply again once the module is re-enabled).
 */
class RoleController extends Controller
{
    public function index()
    {
        $school = $this->school();
        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get()
            ->each(fn (Role $role) => $role->active_permissions_count = $role->permissions->filter(fn ($p) => $school->moduleEnabled($p->group))->count());

        return view('school.roles.index', [
            'roles' => $roles,
            'enabledModules' => $school->enabledModules(),
            'disabledModules' => $school->disabledModules(),
        ]);
    }

    public function create()
    {
        return view('school.roles.form', ['role' => new Role] + $this->formData([]));
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $this->validated($request);
        $role = Role::create(['name' => $data['name'], 'key' => Str::slug($data['name'], '_').'_'.Str::lower(Str::random(4))]);
        $this->syncPermissions($role, $data['permissions'] ?? []);
        $audit->log('role.created', $role);

        return redirect()->route('roles.index')->with('success', __('Saved.'));
    }

    public function edit(Role $role)
    {
        if ($role->isPromoter()) {
            return $this->locked();
        }

        return view('school.roles.form', ['role' => $role] + $this->formData($role->permissions()->pluck('permissions.id')->all()));
    }

    public function update(Request $request, Role $role, AuditLogger $audit)
    {
        if ($role->isPromoter()) {
            return $this->locked();
        }
        $data = $this->validated($request);
        $before = $role->permissions()->pluck('permissions.key')->all();
        $role->update(['name' => $data['name']]);
        $this->syncPermissions($role, $data['permissions'] ?? []);
        $after = $role->permissions()->pluck('permissions.key')->all();

        $audit->log('role.permissions_updated', $role, [
            'count' => count($after),
            'granted' => array_values(array_diff($after, $before)),
            'revoked' => array_values(array_diff($before, $after)),
        ]);

        return redirect()->route('roles.index')->with('success', __('Saved.'));
    }

    public function destroy(Role $role)
    {
        if ($role->isPromoter() || $role->is_system || $role->users()->exists()) {
            return back()->with('error', __('System roles and roles in use cannot be deleted.'));
        }
        $role->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function locked()
    {
        return redirect()->route('roles.index')->with('error', __('The promoter role always holds every permission of the school: it cannot be changed.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
    }

    /**
     * Ticked permissions are only accepted from enabled modules; the role's
     * permissions in disabled modules (not shown on the form) are preserved.
     */
    private function syncPermissions(Role $role, array $ids): void
    {
        $school = $this->school();

        $granted = Permission::whereIn('id', $ids)->get()
            ->filter(fn (Permission $p) => $school->moduleEnabled($p->group))->pluck('id');
        $kept = $role->permissions()->get()
            ->reject(fn (Permission $p) => $school->moduleEnabled($p->group))->pluck('id');

        $role->permissions()->sync($granted->merge($kept)->unique()->values()->all());
    }

    private function formData(array $selected): array
    {
        $school = $this->school();
        $permissions = Permission::orderBy('id')->get()->groupBy('group');

        // Catalogue order, each module with its permissions.
        $modules = collect(ModuleCatalogue::keys())
            ->filter(fn ($m) => $permissions->has($m))
            ->mapWithKeys(fn ($m) => [$m => [
                'permissions' => $permissions[$m],
                'enabled' => $school->moduleEnabled($m),
                'core' => ModuleCatalogue::isCore($m),
            ]]);

        return ['modules' => $modules, 'selected' => $selected];
    }
}
