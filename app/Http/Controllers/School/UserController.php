<?php

namespace App\Http\Controllers\School;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Users of the current school, managed by its promoter: he creates the accounts
 * (accountant, secretary, teachers…) and gives them roles. The promoter role is
 * given by the platform only, and a promoter's account stays active.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::where('school_id', $this->school()->id)->with('roles')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'ilike', "%$s%")->orWhere('email', 'ilike', "%$s%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('school.users.index', compact('users'));
    }

    public function create()
    {
        return view('school.users.form', ['user' => new User(['is_active' => true, 'locale' => $this->school()->default_locale])] + $this->options());
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $this->validated($request);
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'school_id' => $this->school()->id, 'name' => $data['name'], 'email' => $data['email'],
                'password' => $data['password'], 'locale' => $data['locale'], 'is_active' => $data['is_active'] ?? false,
            ]);
            $user->roles()->sync($data['roles']);
            $this->link($user, $data);

            return $user;
        });
        $audit->log('user.created', $user, ['roles' => $data['roles']]);

        return redirect()->route('users.index')->with('success', __('User created.'));
    }

    public function edit(User $user)
    {
        $this->guard($user);
        $this->guardPromoter($user);

        return view('school.users.form', compact('user') + $this->options());
    }

    public function update(Request $request, User $user, AuditLogger $audit)
    {
        $this->guard($user);
        $this->guardPromoter($user);
        $data = $this->validated($request, $user);
        $promoter = $user->isPromoter();
        if ($promoter) {
            // The promoter role is kept and his account stays active: only the platform changes that.
            $data['roles'] = array_merge($data['roles'] ?? [], [$this->promoterRoleId()]);
            $data['is_active'] = true;
        } elseif ($user->is($request->user()) && empty($data['is_active'])) {
            return back()->withInput()->with('error', __('You cannot disable your own account.'));
        }
        DB::transaction(function () use ($user, $data) {
            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'locale' => $data['locale'], 'is_active' => $data['is_active'] ?? false]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            $user->roles()->sync($data['roles']);
            $this->link($user, $data);
        });
        $audit->log('user.updated', $user, ['roles' => $data['roles']]);

        return redirect()->route('users.index')->with('success', __('Saved.'));
    }

    private function guard(User $user): void
    {
        abort_unless($user->school_id === $this->school()->id, 404);
    }

    /** Only a promoter edits a promoter's account. */
    private function guardPromoter(User $user): void
    {
        abort_if($user->isPromoter() && ! request()->user()->isPromoter(), 403);
    }

    private function promoterRoleId(): int
    {
        return (int) Role::where('key', Role::PROMOTER)->value('id');
    }

    private function options(): array
    {
        return [
            'roles' => Role::where('key', '!=', Role::PROMOTER)->orderBy('name')->get(),
            'staff' => StaffMember::orderBy('last_name')->get(),
            'students' => Student::where('status', 'active')->orderBy('last_name')->get(),
            'guardians' => Guardian::orderBy('full_name')->get(),
        ];
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            'locale' => ['required', Rule::in(array_keys(config('siges.locales')))],
            'is_active' => ['nullable', 'boolean'],
            'roles' => [$user?->isPromoter() ? 'nullable' : 'required', 'array', $user?->isPromoter() ? 'min:0' : 'min:1'],
            'roles.*' => [tenant_exists('roles'), Rule::notIn([$this->promoterRoleId()])],
            'staff_member_id' => ['nullable', tenant_exists('staff_members')],
            'student_id' => ['nullable', tenant_exists('students')],
            'guardian_id' => ['nullable', tenant_exists('guardians')],
        ]);
    }

    private function link(User $user, array $data): void
    {
        StaffMember::where('user_id', $user->id)->update(['user_id' => null]);
        Student::where('user_id', $user->id)->update(['user_id' => null]);
        Guardian::where('user_id', $user->id)->update(['user_id' => null]);
        if (! empty($data['staff_member_id'])) {
            StaffMember::whereKey($data['staff_member_id'])->update(['user_id' => $user->id]);
        }
        if (! empty($data['student_id'])) {
            Student::whereKey($data['student_id'])->update(['user_id' => $user->id]);
        }
        if (! empty($data['guardian_id'])) {
            Guardian::whereKey($data['guardian_id'])->update(['user_id' => $user->id]);
        }
    }
}
