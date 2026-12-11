<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\School\Models\School;
use App\Domain\School\Modules\ModuleCatalogue;

class ModuleTest extends SeededTestCase
{
    private function disable(string ...$modules): School
    {
        $school = School::where('code', 'GSS')->firstOrFail();
        // Stored as the super admin's form would leave it: the module is off (its dependents follow).
        $school->settings = array_merge($school->settings ?? [], ['disabled_modules' => $modules]);
        $school->save();

        return $school;
    }

    public function test_catalogue_keeps_core_modules_and_resolves_dependencies(): void
    {
        $enabled = ModuleCatalogue::resolveEnabled(['report_cards']);
        $this->assertContains('administration', $enabled);
        $this->assertContains('assessment', $enabled);
        $this->assertContains('students', $enabled);
        $this->assertNotContains('finance', $enabled);

        $disabled = ModuleCatalogue::resolveDisabled(['students', 'academic']);
        $this->assertNotContains('academic', $disabled);
        $this->assertContains('finance', $disabled);
        $this->assertContains('report_cards', $disabled);
        $this->assertNotContains('services', $disabled);
    }

    public function test_disabled_module_refuses_its_permissions_and_pages(): void
    {
        $this->disable('finance');
        $accountant = $this->user('accountant@greenfield.test');

        $this->actingAs($accountant)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('students.index'))->assertOk();
        $this->assertFalse($accountant->fresh()->hasPermission('finance.view'));

        // Even the school administrator cannot use it, and the menu entry is gone.
        $this->actingAs($this->admin())->get(route('fees.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->assertDontSee(route('invoices.index'));
    }

    public function test_disabling_a_module_disables_its_dependents(): void
    {
        $this->disable('assessment');
        $this->actingAs($this->admin())->get(route('report-cards.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('assessments.index'))->assertForbidden();
    }

    public function test_services_module_guards_the_announcements_page(): void
    {
        $this->disable('services');
        $this->actingAs($this->admin())->get(route('announcements.index'))->assertForbidden();
    }

    public function test_re_enabling_a_module_restores_role_permissions(): void
    {
        $school = $this->disable('finance');
        $school->setEnabledModules(ModuleCatalogue::keys());
        $school->save();

        $this->actingAs($this->user('accountant@greenfield.test'))->get(route('invoices.index'))->assertOk();
    }

    public function test_role_update_keeps_permissions_of_disabled_modules(): void
    {
        $this->disable('finance');
        $role = Role::withoutGlobalScopes()->where('key', 'accountant')->firstOrFail();
        $studentsView = Permission::where('key', 'students.view')->value('id');
        $studentsEdit = Permission::where('key', 'students.edit')->value('id');
        $financeView = Permission::where('key', 'finance.view')->value('id');

        $this->actingAs($this->admin())->put(route('roles.update', $role), [
            'name' => $role->name,
            'permissions' => [$studentsView, $studentsEdit],
        ])->assertRedirect(route('roles.index'));

        $keys = $role->permissions()->pluck('permissions.key')->all();
        $this->assertContains('students.edit', $keys);
        $this->assertContains('finance.view', $keys);      // kept, module disabled
        $this->assertContains('payments.manage', $keys);   // kept, module disabled

        // A permission of a disabled module cannot be granted through the form.
        $secretary = Role::withoutGlobalScopes()->where('key', 'secretary')->firstOrFail();
        $this->actingAs($this->admin())->put(route('roles.update', $secretary), [
            'name' => $secretary->name,
            'permissions' => [$studentsView, $financeView],
        ]);
        $this->assertNotContains('finance.view', $secretary->permissions()->pluck('permissions.key')->all());
    }

    public function test_super_admin_chooses_modules_on_the_school_form(): void
    {
        $school = School::where('code', 'GSS')->firstOrFail();
        $super = $this->user('superadmin@siges.test');

        $this->actingAs($super)->get(route('admin.schools.edit', $school))->assertOk()->assertSee('modules[]', false);

        $this->actingAs($super)->put(route('admin.schools.update', $school), [
            'name' => $school->name, 'code' => $school->code, 'type' => $school->type,
            'default_locale' => $school->default_locale, 'timezone' => $school->timezone,
            'currency' => $school->currency, 'grading_scale' => $school->grading_scale,
            'modules' => ['report_cards'],
        ])->assertSessionHasNoErrors();

        $school->refresh();
        $this->assertTrue($school->moduleEnabled('administration'));
        $this->assertTrue($school->moduleEnabled('assessment')); // requirement added
        $this->assertFalse($school->moduleEnabled('finance'));
    }

    public function test_role_form_shows_module_toggles(): void
    {
        $this->disable('exams');
        $this->actingAs($this->admin())->get(route('roles.create'))->assertOk()
            ->assertSee('module-toggle', false)
            ->assertSee('Modules not enabled for this school');
    }
}
