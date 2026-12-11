<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;

/** The super administrator runs the platform only; the promoter runs everything in his own school. */
class PlatformTest extends SeededTestCase
{
    private function superAdmin(): User
    {
        return User::where('is_super_admin', true)->firstOrFail();
    }

    private function school(): School
    {
        return School::where('code', 'GSS')->firstOrFail();
    }

    public function test_the_promoter_replaces_the_school_administrator(): void
    {
        $promoter = $this->user('promoter@greenfield.test');
        $this->assertTrue($promoter->hasRole('promoter'));
        $this->assertSame(0, Role::withoutGlobalScopes()->where('key', 'school_admin')->count());
        $this->assertSame('Promoter', $promoter->roleNames());
        app()->setLocale('fr');
        $this->assertSame('Promoteur', $promoter->fresh()->roleNames());
    }

    public function test_the_platform_menu_and_dashboard_offer_every_platform_page(): void
    {
        $this->actingAs($this->superAdmin());
        $page = $this->get(route('dashboard'))->assertOk();
        foreach (['admin.schools.index', 'admin.promoters.index', 'admin.users.index', 'admin.audit', 'admin.deliveries'] as $route) {
            $page->assertSee(route($route), false);
            $this->get(route($route))->assertOk();
        }
    }

    public function test_the_super_admin_stays_on_the_platform(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get(route('students.index'))->assertRedirect(route('admin.schools.index'));
        $this->get(route('roles.index'))->assertRedirect(route('admin.schools.index'));
        $this->get(route('users.index'))->assertRedirect(route('admin.schools.index'));
        $page = $this->get(route('dashboard'))->assertOk();
        $page->assertDontSee(route('students.index'), false)->assertDontSee(__('Back to platform'));

        // His account list shows only platform accounts: super administrators and promoters.
        $this->get(route('admin.users.index'))->assertOk()
            ->assertSee('superadmin@siges.test')->assertSee('promoter@greenfield.test')
            ->assertDontSee('teacher@greenfield.test');
        // School staff accounts belong to the promoter.
        $this->post(route('admin.users.toggle', $this->user('teacher@greenfield.test')))->assertForbidden();
        $this->post(route('admin.users.password', $this->user('teacher@greenfield.test')), ['password' => 'Another@123'])->assertForbidden();
    }

    public function test_the_promoter_holds_every_permission_of_his_enabled_modules(): void
    {
        $promoter = $this->user('promoter@greenfield.test');
        $this->actingAs($promoter);
        // Even a permission his role was never given in the database.
        $promoter->roles()->first()->permissions()->detach();
        $promoter->flushPermissionCache();

        $this->assertTrue($promoter->can('finance.view'));
        $this->assertTrue($promoter->can('roles.manage'));
        $this->assertFalse($promoter->can('portal.view'), 'the portal is for students and parents');

        $school = $this->school();
        $school->setEnabledModules(array_diff(\App\Domain\School\Modules\ModuleCatalogue::keys(), ['finance']));
        $school->save();
        $this->assertFalse($promoter->fresh()->can('finance.view'), 'a module off is off for him too');
    }

    public function test_the_promoter_gives_roles_and_permissions_but_the_promoter_role_is_locked(): void
    {
        $promoter = $this->user('promoter@greenfield.test');
        $this->actingAs($promoter);

        // He grants a permission to the accountant role.
        $role = Role::where('key', 'accountant')->firstOrFail();
        $ids = $role->permissions()->pluck('permissions.id')->push(Permission::where('key', 'exams.documents')->value('id'))->all();
        $this->put(route('roles.update', $role), ['name' => $role->name, 'permissions' => $ids])->assertRedirect(route('roles.index'));
        $this->assertTrue($role->fresh()->permissions()->where('key', 'exams.documents')->exists());

        // The promoter role cannot be edited, deleted, or given to someone from the school.
        $promoterRole = Role::where('key', 'promoter')->firstOrFail();
        $this->get(route('roles.edit', $promoterRole))->assertRedirect(route('roles.index'));
        $this->put(route('roles.update', $promoterRole), ['name' => 'X', 'permissions' => []])->assertRedirect(route('roles.index'));
        $this->assertSame('Promoter', $promoterRole->fresh()->name);
        $this->delete(route('roles.destroy', $promoterRole))->assertRedirect();
        $this->assertNotNull($promoterRole->fresh());
        $this->get(route('roles.index'))->assertOk()->assertDontSee(route('roles.edit', $promoterRole), false);

        $this->post(route('users.store'), [
            'name' => 'Comptable', 'email' => 'compta@greenfield.test', 'password' => 'Secret@123', 'locale' => 'fr',
            'is_active' => 1, 'roles' => [$promoterRole->id],
        ])->assertSessionHasErrors('roles.0');
        $this->get(route('users.create'))->assertOk()->assertDontSee('name="roles[]" value="'.$promoterRole->id.'"', false);

        // He creates an accountant, who only gets the accountant's permissions.
        $this->post(route('users.store'), [
            'name' => 'Comptable', 'email' => 'compta@greenfield.test', 'password' => 'Secret@123', 'locale' => 'fr',
            'is_active' => 1, 'roles' => [$role->id],
        ])->assertRedirect(route('users.index'));
        $accountant = User::where('email', 'compta@greenfield.test')->firstOrFail();
        $this->assertTrue($accountant->can('finance.view'));
        $this->assertFalse($accountant->can('roles.manage'));

        // His own account keeps the promoter role and stays active.
        $this->put(route('users.update', $promoter), [
            'name' => $promoter->name, 'email' => $promoter->email, 'locale' => 'fr', 'is_active' => 0, 'roles' => [$role->id],
        ])->assertRedirect(route('users.index'));
        $promoter = $promoter->fresh();
        $this->assertTrue($promoter->is_active);
        $this->assertTrue($promoter->hasRole('promoter'));
    }

    public function test_the_super_admin_manages_promoters_and_accounts(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($super);
        $school = $this->school();

        $this->get(route('admin.promoters.index'))->assertOk()->assertSee('promoter@greenfield.test')->assertDontSee('teacher@greenfield.test');

        $this->post(route('admin.users.store'), ['kind' => 'promoter', 'school_id' => $school->id, 'name' => 'Second Promoter', 'email' => 'p2@greenfield.test', 'password' => 'Secret@123'])->assertRedirect();
        $p2 = User::where('email', 'p2@greenfield.test')->firstOrFail();
        $this->assertEquals($school->id, $p2->school_id);
        $this->assertTrue($p2->hasRole('promoter'));

        $this->post(route('admin.users.store'), ['kind' => 'super', 'name' => 'Second Super', 'email' => 's2@siges.test', 'password' => 'Secret@123'])->assertRedirect();
        $this->assertTrue(User::where('email', 's2@siges.test')->firstOrFail()->isSuperAdmin());

        $this->post(route('admin.users.store'), ['kind' => 'promoter', 'name' => 'No School', 'email' => 'p3@greenfield.test', 'password' => 'Secret@123'])->assertSessionHasErrors('school_id');

        $this->post(route('admin.users.toggle', $p2))->assertRedirect();
        $this->assertFalse($p2->fresh()->is_active);
        $this->post(route('admin.users.toggle', $super))->assertRedirect();
        $this->assertTrue($super->fresh()->is_active, 'cannot disable himself');

        $this->post(route('admin.users.password', $p2), ['password' => 'Another@123'])->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Another@123', $p2->fresh()->password));
    }

    public function test_platform_pages_are_reserved_to_the_super_admin(): void
    {
        $promoter = $this->user('promoter@greenfield.test');
        $this->actingAs($promoter);
        foreach (['admin.users.index', 'admin.promoters.index', 'admin.audit', 'admin.deliveries', 'admin.schools.index'] as $route) {
            $this->assertNotSame(200, $this->get(route($route))->getStatusCode(), $route);
        }
    }

    public function test_the_super_admin_supervises_what_each_school_does(): void
    {
        $school = $this->school();
        $promoter = $this->user('promoter@greenfield.test');
        $promoter->forceFill(['last_login_at' => now()->subHour()])->save();
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.schools.index'))->assertOk()->assertSee(route('admin.schools.show', $school), false);

        $page = $this->get(route('admin.schools.show', $school))->assertOk()
            ->assertSee(__('Use of the modules'))->assertSee(__('enums.perm_group.finance'))
            ->assertSee('promoter@greenfield.test')
            ->assertSee(route('admin.audit', ['school_id' => $school->id]), false);
        $students = \Illuminate\Support\Facades\DB::table('students')->where('school_id', $school->id)->where('status', 'active')->count();
        $this->assertGreaterThan(0, $students);
        $page->assertSee((string) $students);

        // A disabled module is shown as such; a school without promoter is flagged.
        $school->setEnabledModules(array_diff(\App\Domain\School\Modules\ModuleCatalogue::keys(), ['finance']));
        $school->save();
        $promoter->roles()->detach();
        $this->get(route('admin.schools.show', $school))->assertOk()
            ->assertSee(__('Disabled'))->assertSee(__('The school has no promoter.'));

        // Supervision only: the promoter cannot open it.
        $this->actingAs($this->user('teacher@greenfield.test'))->get(route('admin.schools.show', $school))->assertStatus(403);
    }
}
