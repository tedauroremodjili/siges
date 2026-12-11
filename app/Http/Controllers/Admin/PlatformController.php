<?php

namespace App\Http\Controllers\Admin;

use App\Application\School\SchoolProvisioner;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Notification\Models\NotificationDelivery;
use App\Domain\School\Models\School;
use App\Domain\Shared\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The Super Administrator's platform. He manages the schools, their modules and
 * their promoters, and supervises the whole platform (audit trail, messages).
 * He never works inside a school: its users, roles and permissions belong to
 * its promoter.
 */
class PlatformController extends Controller
{
    // ---- Accounts ----------------------------------------------------------

    public function users(Request $request)
    {
        return $this->userList($request, $request->input('role'));
    }

    public function promoters(Request $request)
    {
        return $this->userList($request, 'promoter');
    }

    private function userList(Request $request, ?string $role)
    {
        // Platform accounts only: the super administrators and the promoters.
        $users = User::with('school', 'roles')
            ->where(fn ($q) => $q->where('is_super_admin', true)->orWhereHas('roles', fn ($r) => $r->withoutGlobalScopes()->where('key', Role::PROMOTER)))
            ->when($role === 'super', fn ($q) => $q->where('is_super_admin', true))
            ->when($role === 'promoter', fn ($q) => $q->whereHas('roles', fn ($r) => $r->withoutGlobalScopes()->where('key', Role::PROMOTER)))
            ->when($request->school_id, fn ($q, $id) => $q->where('school_id', $id))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'ilike', "%$term%")->orWhere('email', 'ilike', "%$term%")))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_super_admin')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'role' => $role,
            'schools' => School::orderBy('name')->get(),
        ]);
    }

    /** New promoter for a school, or a new super administrator. */
    public function storeUser(Request $request, SchoolProvisioner $provisioner, AuditLogger $audit)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['promoter', 'super'])],
            'school_id' => ['required_if:kind,promoter', 'nullable', Rule::exists('schools', 'id')],
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);

        if ($data['kind'] === 'super') {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'is_super_admin' => true, 'locale' => app()->getLocale()]);
            $audit->log('platform.super_admin_created', $user);

            return back()->with('success', __('Super administrator created.'));
        }

        $school = School::findOrFail($data['school_id']);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'school_id' => $school->id, 'locale' => $school->default_locale]);
        $user->roles()->attach($provisioner->roleId($school, 'promoter'));
        $audit->log('platform.promoter_created', $user, ['school' => $school->code]);

        return back()->with('success', __('Promoter added.'));
    }

    public function toggleUser(Request $request, User $user, AuditLogger $audit)
    {
        $this->guardPlatformAccount($user);
        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot disable your own account.'));
        }
        $user->update(['is_active' => ! $user->is_active]);
        $audit->log($user->is_active ? 'platform.user_enabled' : 'platform.user_disabled', $user);

        return back()->with('success', __('Saved.'));
    }

    public function resetPassword(Request $request, User $user, AuditLogger $audit)
    {
        $this->guardPlatformAccount($user);
        $data = $request->validate(['password' => ['required', Password::min(8)]]);
        $user->update(['password' => $data['password']]);
        $audit->log('platform.password_reset', $user);

        return back()->with('success', __('Password changed for :name.', ['name' => $user->name]));
    }

    /** School staff accounts belong to the school's promoter, not to the platform. */
    private function guardPlatformAccount(User $user): void
    {
        abort_unless($user->isSuperAdmin() || $user->roles()->withoutGlobalScopes()->where('key', Role::PROMOTER)->exists(), 403);
    }

    // ---- Whole-platform history ---------------------------------------------

    public function audit(Request $request)
    {
        $logs = AuditLog::with('user', 'school')
            ->when($request->school_id, fn ($q, $id) => $request->school_id === 'platform' ? $q->whereNull('school_id') : $q->where('school_id', $id))
            ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "$a%"))
            ->latest('created_at')->paginate(40)->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            'schools' => School::orderBy('name')->get(),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function deliveries(Request $request)
    {
        $deliveries = NotificationDelivery::with('school')
            ->when($request->school_id, fn ($q, $id) => $q->where('school_id', $id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->channel, fn ($q, $c) => $q->where('channel', $c))
            ->latest('id')->paginate(40)->withQueryString();
        $counts = NotificationDelivery::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.deliveries', ['deliveries' => $deliveries, 'counts' => $counts, 'schools' => School::orderBy('name')->get()]);
    }
}
