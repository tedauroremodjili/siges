<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\School\Modules\ModuleCatalogue;
use App\Domain\Student\Models\Student;

class StudentLoginTest extends SeededTestCase
{
    private function studentWithoutAccount(): Student
    {
        $this->greenfield();
        auth()->logout();

        return Student::whereNull('user_id')->where('status', 'active')->firstOrFail();
    }

    /** Creates the access as the school would, and returns the password shown once. */
    private function createAccess(Student $student): string
    {
        $this->actingAs($this->admin())->post(route('students.account', $student))
            ->assertRedirect()->assertSessionHas('student_credentials');

        return session('student_credentials')['password'];
    }

    public function test_login_page_offers_a_student_tab(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('form-student', false)
            ->assertSee(route('login.student'), false)
            ->assertSee('name="matricule"', false);
    }

    public function test_the_student_signs_in_with_the_matricule_alone(): void
    {
        $student = $this->studentWithoutAccount();
        $this->get(route('login'))->assertDontSee('name="student_password"', false);

        // Case and spaces do not matter; the account is opened at the first sign-in.
        $this->post(route('login.student'), ['matricule' => '  '.strtolower($student->matricule).' '])
            ->assertRedirect(route('portal.index'));
        $user = User::find($student->fresh()->user_id);
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('student'));
        $this->assertAuthenticatedAs($user);
        // No password to change: the student space opens straight away.
        $this->get(route('portal.index'))->assertOk()->assertSee($student->first_name);

        // Next time, the same account.
        $this->post('/logout');
        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertRedirect(route('portal.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::where('school_id', $student->school_id)->whereHas('roles', fn ($q) => $q->where('key', 'student'))->where('name', $student->full_name)->count());
    }

    public function test_an_access_created_by_the_school_signs_in_without_its_password(): void
    {
        $student = $this->studentWithoutAccount();
        $this->createAccess($student);
        $this->post('/logout');

        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertRedirect(route('portal.index'));
        $this->get(route('portal.index'))->assertOk();
    }

    public function test_unknown_matricule_inactive_student_or_closed_access_is_refused(): void
    {
        $student = $this->studentWithoutAccount();
        $this->post(route('login.student'), ['matricule' => 'NOPE-0000'])->assertSessionHasErrors('matricule');

        $student->update(['status' => 'left']);
        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertSessionHasErrors('matricule');
        $this->assertNull($student->fresh()->user_id, 'no account opened for a student who left');

        $other = Student::whereNull('user_id')->where('status', 'active')->firstOrFail();
        $this->createAccess($other);
        $this->post('/logout');
        User::find($other->fresh()->user_id)->update(['is_active' => false]);
        $this->post(route('login.student'), ['matricule' => $other->matricule])->assertSessionHasErrors('matricule');
        $this->assertGuest();
    }

    public function test_attempts_are_limited(): void
    {
        $student = $this->studentWithoutAccount();
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.student'), ['matricule' => 'NOPE-'.$i]);
        }
        // Even a real matricule is refused while locked.
        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertSessionHasErrors('matricule');
        $this->assertGuest();
    }

    public function test_student_login_is_refused_when_the_portal_module_is_off(): void
    {
        $student = $this->studentWithoutAccount();
        $school = School::where('code', 'GSS')->firstOrFail();
        $school->setEnabledModules(array_diff(ModuleCatalogue::keys(), ['portal']));
        $school->save();

        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertSessionHasErrors('matricule');
        $this->assertGuest();
        $this->assertNull($student->fresh()->user_id);
    }

    public function test_student_without_e_mail_gets_no_e_mail_notifications(): void
    {
        $student = $this->studentWithoutAccount();
        $student->update(['email' => null]);
        $this->createAccess($student);

        $user = User::find($student->fresh()->user_id);
        $this->assertStringEndsWith('@students.siges.invalid', $user->email);
        $this->assertSame(['sms'], $user->notification_channels);
    }

    public function test_teacher_cannot_create_student_access(): void
    {
        $student = $this->studentWithoutAccount();
        $this->actingAs($this->user('teacher@greenfield.test'))->post(route('students.account', $student))->assertForbidden();
    }
}
