<?php

namespace Tests\Feature;

use App\Application\Student\StudentAccountService;
use App\Domain\Identity\Models\User;
use App\Domain\Student\Models\Enrollment;
use Illuminate\Support\Facades\Hash;

/** Students get their password from the class access slips, then choose their own at the first sign-in. */
class StudentAccessSlipTest extends SeededTestCase
{
    public function test_printing_the_slips_gives_an_access_to_every_student_of_the_class(): void
    {
        $this->greenfield();
        $class = $this->cls('Grade 9');
        $this->actingAs($this->admin())
            ->post(route('classes.access-slips', $class))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $students = Enrollment::with('student')->where('class_id', $class->id)->where('status', 'active')->get()->pluck('student');
        $this->assertCount(25, $students);
        foreach ($students as $student) {
            $this->assertNotNull($student->fresh()->user_id);
            $this->assertTrue(User::find($student->fresh()->user_id)->must_change_password);
        }
    }

    public function test_slips_renew_only_students_who_never_signed_in(): void
    {
        $this->greenfield();
        $class = $this->cls('Grade 9');
        $students = Enrollment::with('student')->where('class_id', $class->id)->where('status', 'active')->get()->pluck('student');
        $service = app(StudentAccountService::class);

        $first = collect($service->issueSlips($students));
        $this->assertSame(25, $first->where('state', 'created')->count());

        // One student signs in and chooses his password.
        $active = $students->first()->fresh();
        User::find($active->user_id)->forceFill(['last_login_at' => now(), 'must_change_password' => false, 'password' => 'Mine@12345'])->save();

        $second = collect($service->issueSlips($students->map->fresh()));
        $this->assertSame(['active' => 1, 'renewed' => 24], $second->countBy('state')->sortKeys()->all());
        $this->assertNull($second->firstWhere('state', 'active')['password']);
        $this->assertTrue(Hash::check('Mine@12345', User::find($active->user_id)->password), 'his own password is kept');
    }

    public function test_a_student_with_a_slip_signs_in_with_the_matricule_alone(): void
    {
        $this->greenfield();
        $student = Enrollment::with('student')->where('class_id', $this->cls('Grade 9')->id)->firstOrFail()->student;
        app(StudentAccountService::class)->issueSlips([$student]);
        auth()->logout();

        $this->post(route('login.student'), ['matricule' => strtolower($student->matricule)])->assertRedirect(route('portal.index'));
        // No password to choose: the student space opens straight away.
        $this->get(route('portal.index'))->assertOk();
    }

    public function test_the_demo_student_can_sign_in(): void
    {
        $parent = $this->user('parent@greenfield.test');
        $student = $parent->guardian->students()->firstOrFail();
        $this->post(route('login.student'), ['matricule' => $student->matricule])->assertRedirect(route('portal.index'));
        $this->get(route('portal.index'))->assertOk()->assertSee($student->matricule);
    }

    public function test_only_staff_allowed_to_edit_students_print_slips(): void
    {
        $this->greenfield();
        $this->actingAs($this->user('teacher@greenfield.test'))
            ->post(route('classes.access-slips', $this->cls('Grade 9')))->assertForbidden();
    }
}
