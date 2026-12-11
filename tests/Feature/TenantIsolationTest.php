<?php

namespace Tests\Feature;

use App\Domain\Shared\Tenancy\TenantContext;
use App\Domain\Student\Models\Student;

class TenantIsolationTest extends SeededTestCase
{
    public function test_provisioning_creates_roles_categories_and_default_workflow(): void
    {
        [$school, $admin] = $this->createSchool('NEW');
        $this->inSchool($school, $admin);

        $this->assertTrue($admin->hasRole('promoter'));
        $this->assertTrue($admin->can('finance.view'));
        $this->assertFalse($admin->can('portal.view'));
        $this->assertSame(['AS', 'EX', 'HW'], \App\Domain\Assessment\Models\AssessmentCategory::pluck('code')->sort()->values()->all());
        $workflow = \App\Domain\Assessment\Models\AssessmentWorkflow::with('steps')->firstOrFail();
        $this->assertEquals(100, $workflow->steps->sum('weight'));
    }

    public function test_a_school_never_sees_another_school_data(): void
    {
        $this->greenfield();
        $greenfieldStudent = Student::firstOrFail();
        $this->assertSame(90, Student::count());

        [$other, $otherAdmin] = $this->createSchool('OTH');
        $this->inSchool($other, $otherAdmin);
        $this->assertSame(0, Student::count());
        $this->assertNull(Student::find($greenfieldStudent->id));

        $this->actingAs($otherAdmin)->get(route('students.show', $greenfieldStudent->id))->assertNotFound();
        $this->actingAs($otherAdmin)->get(route('students.index'))->assertOk()->assertDontSee($greenfieldStudent->matricule);
    }

    public function test_a_promoter_manages_only_the_users_and_students_of_his_school(): void
    {
        $this->greenfield();
        $teacher = $this->user('teacher@greenfield.test');
        $student = Student::firstOrFail();
        $greenfieldRole = \App\Domain\Identity\Models\Role::where('key', 'teacher')->value('id');

        [$other, $promoter] = $this->createSchool('OTH');
        $this->inSchool($other, $promoter);
        $this->actingAs($promoter);

        // Lists: nothing from Greenfield, and never the platform super administrator.
        $this->get(route('users.index'))->assertOk()
            ->assertDontSee('teacher@greenfield.test')->assertDontSee('superadmin@siges.test');
        $this->get(route('students.index'))->assertOk()->assertDontSee($student->matricule);

        // Direct links and writes on another school's records are refused.
        $this->get(route('users.edit', $teacher))->assertNotFound();
        $this->put(route('users.update', $teacher), ['name' => 'Hacked', 'email' => $teacher->email, 'locale' => 'en', 'roles' => [$greenfieldRole]])->assertNotFound();
        $this->get(route('students.edit', $student->id))->assertNotFound();
        $this->assertNotSame('Hacked', $teacher->fresh()->name);

        // A new account cannot borrow another school's role or student.
        $this->post(route('users.store'), [
            'name' => 'Intruder', 'email' => 'intruder@oth.test', 'password' => 'Siges@2026', 'locale' => 'en',
            'roles' => [$greenfieldRole], 'student_id' => $student->id,
        ])->assertSessionHasErrors(['roles.0', 'student_id']);
        $this->assertNull(\App\Domain\Identity\Models\User::where('email', 'intruder@oth.test')->first());
    }

    public function test_cross_school_write_is_refused(): void
    {
        $greenfield = $this->greenfield();
        [$other] = $this->createSchool('OTH');
        app(TenantContext::class)->set($other);

        $this->expectException(\LogicException::class);
        \App\Domain\Academic\Models\Subject::create(['school_id' => $greenfield->id, 'name' => 'Hack', 'code' => 'HCK']);
    }

    public function test_super_admin_never_works_inside_a_school(): void
    {
        $super = $this->user('superadmin@siges.test');
        $school = \App\Domain\School\Models\School::where('code', 'GSS')->first();

        $this->actingAs($super)->get(route('dashboard'))->assertOk()->assertSee('Greenfield');
        $this->actingAs($super)->get(route('students.index'))->assertRedirect(route('admin.schools.index'));
        // Even with an old session key, no school is opened for him.
        $this->actingAs($super)->withSession(['tenant_school_id' => $school->id])
            ->get(route('settings'))->assertRedirect(route('admin.schools.index'));
        $this->assertFalse($super->can('students.view'));
    }

    public function test_a_school_logo_only_shows_inside_that_school(): void
    {
        $super = $this->user('superadmin@siges.test');
        $school = \App\Domain\School\Models\School::where('code', 'GSS')->first();
        $school->update(['logo_path' => 'logos/greenfield.png']);

        $this->actingAs($super)->get(route('dashboard'))->assertOk()
            ->assertDontSee('logos/greenfield.png')
            ->assertSee('logo-emblem.png');
        $this->actingAs($super)->withSession(['tenant_school_id' => $school->id])
            ->get(route('admin.schools.index'))->assertOk()
            ->assertDontSee('logos/greenfield.png');
    }
}
