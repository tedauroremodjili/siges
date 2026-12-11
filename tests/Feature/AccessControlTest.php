<?php

namespace Tests\Feature;

class AccessControlTest extends SeededTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }

    public function test_login_with_valid_and_invalid_credentials(): void
    {
        $this->post(route('login'), ['email' => 'promoter@greenfield.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'promoter@greenfield.test', 'password' => 'Siges@2026'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_teacher_cannot_reach_finance_or_administration(): void
    {
        $teacher = $this->user('teacher@greenfield.test');
        $this->actingAs($teacher)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('users.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.schools.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('assessments.index'))->assertOk();
    }

    public function test_accountant_reaches_finance_but_not_grades_entry(): void
    {
        $accountant = $this->user('accountant@greenfield.test');
        $this->actingAs($accountant)->get(route('invoices.index'))->assertOk();
        $this->actingAs($accountant)->get(route('finance.reports'))->assertOk();
        $this->actingAs($accountant)->get(route('assessments.create'))->assertForbidden();
    }

    public function test_parent_only_sees_the_portal(): void
    {
        $parent = $this->user('parent@greenfield.test');
        $this->actingAs($parent)->get(route('portal.index'))->assertOk();
        $this->actingAs($parent)->get(route('students.index'))->assertForbidden();
    }

    public function test_interface_follows_the_user_language(): void
    {
        $director = $this->user('director@greenfield.test'); // locale fr
        $this->actingAs($director)->get(route('students.index'))->assertOk()->assertSee('Élèves');

        $admin = $this->admin(); // locale en
        $this->actingAs($admin)->get(route('students.index'))->assertOk()->assertSee('Students');
    }

    public function test_non_numeric_ids_are_not_found_rather_than_server_errors(): void
    {
        $this->actingAs($this->admin());
        $this->get('/students/abc')->assertNotFound();
        $this->get('/documents/xyz')->assertNotFound();
        $this->post('/exams/1/pdf/unknown')->assertNotFound();
    }
}
