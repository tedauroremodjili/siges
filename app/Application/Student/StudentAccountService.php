<?php

namespace App\Application\Student;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Student access to the portal: a user account tied to the student's matricule.
 * Students sign in with their matricule alone; the account is opened at the first sign-in.
 */
class StudentAccountService
{
    /** Login e-mails of students without an address of their own: reserved domain, never delivered. */
    public const PLACEHOLDER_DOMAIN = 'students.siges.invalid';

    /** @return string the generated password, to hand to the student */
    public function create(Student $student): string
    {
        if ($student->user_id) {
            throw new BusinessRuleViolation(__('This student already has an access.'));
        }

        return DB::transaction(function () use ($student) {
            $school = $student->school ?? tenant()->require();
            $password = $this->generatePassword();
            $ownEmail = $student->email && ! User::where('email', $student->email)->exists() ? $student->email : null;

            $user = User::create([
                'school_id' => $student->school_id,
                'name' => $student->full_name,
                'email' => $ownEmail ?? $this->placeholderEmail($student),
                'password' => $password,
                'locale' => $school->default_locale,
                // No real address: e-mail notifications would go nowhere, keep SMS only.
                'notification_channels' => $ownEmail ? null : ['sms'],
            ]);
            // A password handed out by the school is replaced by the student at the first sign-in.
            $user->forceFill(['must_change_password' => true])->save();
            $role = Role::withoutGlobalScopes()->where('school_id', $student->school_id)->where('key', 'student')->firstOrFail();
            $user->roles()->attach($role->id);
            $student->update(['user_id' => $user->id]);

            return $password;
        });
    }

    /** @return string the new password */
    public function resetPassword(Student $student): string
    {
        $user = $student->user_id ? User::find($student->user_id) : null;
        if (! $user) {
            throw new BusinessRuleViolation(__('This student has no access yet.'));
        }
        $password = $this->generatePassword();
        $user->forceFill(['password' => $password, 'is_active' => true, 'must_change_password' => true])->save();

        return $password;
    }

    /**
     * Access slips of a class: students who have never signed in get a new temporary
     * password (their account is created if needed); students who already chose their
     * own password keep it, unless $renewAll is set.
     *
     * @param  iterable<Student>  $students
     * @return list<array{student: Student, password: ?string, state: string}> state: created|renewed|active
     */
    public function issueSlips(iterable $students, bool $renewAll = false): array
    {
        $slips = [];
        foreach ($students as $student) {
            $user = $student->user_id ? User::find($student->user_id) : null;
            if (! $user) {
                $slips[] = ['student' => $student, 'password' => $this->create($student), 'state' => 'created'];
            } elseif ($renewAll || ! $user->last_login_at || $user->must_change_password) {
                $slips[] = ['student' => $student, 'password' => $this->resetPassword($student), 'state' => 'renewed'];
            } else {
                $slips[] = ['student' => $student, 'password' => null, 'state' => 'active'];
            }
        }

        return $slips;
    }

    /**
     * Students sign in with their matricule alone. The account behind it is created on the
     * first sign-in; the school can still close it (account deactivated).
     * Matricules are unique per school only: a matricule shared by several schools is refused.
     *
     * @return User|string the user, or the reason of the refusal (translated)
     */
    public function signInByMatricule(string $matricule): User|string
    {
        $matricule = mb_strtoupper(trim($matricule));
        $students = $matricule === '' ? collect() : Student::withoutGlobalScopes()
            ->whereRaw('upper(matricule) = ?', [$matricule])->get();

        if ($students->isEmpty()) {
            return __('Unknown matricule.');
        }
        if ($students->count() > 1) {
            return __('This matricule is used by several schools: ask your school for help.');
        }

        $student = $students->first();
        if ($student->status !== 'active') {
            return __('This student is no longer active in the school.');
        }
        $school = \App\Domain\School\Models\School::find($student->school_id);
        if (! $school?->is_active) {
            return __('Your school account is inactive.');
        }
        if (! $school->moduleEnabled('portal')) {
            return __('The student space is not enabled for your school.');
        }

        $user = $student->user_id ? User::find($student->user_id) : null;
        if (! $user) {
            $user = $this->openAccount($student);
        }
        if (! $user->is_active) {
            return __('Your access has been closed by the school.');
        }
        // No password with the matricule: nothing to change at the first sign-in.
        if ($user->must_change_password) {
            $user->forceFill(['must_change_password' => false])->save();
        }

        return $user;
    }

    /** Creates the student's account inside his school (row-level security needs the tenant). */
    private function openAccount(Student $student): User
    {
        $context = app(\App\Domain\Shared\Tenancy\TenantContext::class);
        $previous = $context->school();
        $school = \App\Domain\School\Models\School::find($student->school_id);
        $context->set($school);
        try {
            $student = Student::findOrFail($student->id);
            $this->create($student);

            return User::findOrFail($student->fresh()->user_id);
        } finally {
            $context->set($previous);
        }
    }

    private function placeholderEmail(Student $student): string
    {
        $base = Str::slug($student->school?->code.'-'.$student->matricule) ?: 'student-'.$student->id;
        $email = $base.'@'.self::PLACEHOLDER_DOMAIN;
        for ($i = 2; User::where('email', $email)->exists(); $i++) {
            $email = $base.'-'.$i.'@'.self::PLACEHOLDER_DOMAIN;
        }

        return $email;
    }

    /** Easy to read out and type: no 0/O, 1/l/I. */
    private function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < 10; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}
