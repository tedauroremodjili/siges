<?php

namespace Tests;

use App\Application\School\SchoolProvisioner;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Creates a provisioned school with its administrator. */
    protected function createSchool(string $code = 'TSS'): array
    {
        $school = app(SchoolProvisioner::class)->create(
            ['name' => "School $code", 'code' => $code, 'type' => 'secondary', 'default_locale' => 'en', 'timezone' => 'UTC', 'currency' => 'XAF', 'grading_scale' => 20],
            ['name' => "Admin $code", 'email' => strtolower($code).'@test.local', 'password' => 'Password123'],
        );

        return [$school, User::where('email', strtolower($code).'@test.local')->first()];
    }

    /** Sets the tenant (and authenticated user) for domain-level tests. */
    protected function inSchool(School $school, ?User $user = null): void
    {
        app(TenantContext::class)->set($school);
        if ($user) {
            $this->actingAs($user);
        }
    }

    protected function activeYear(): AcademicYear
    {
        $year = AcademicYear::create(['name' => '2026-2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30', 'status' => 'planned']);
        $year->activate();
        $year->periods()->create(['name' => 'Term 1', 'type' => 'term', 'position' => 1, 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-20']);

        return $year->fresh();
    }

    protected function makeClass(string $name, int $capacity = 50): SchoolClass
    {
        return SchoolClass::create(['name' => $name, 'capacity' => $capacity]);
    }

    protected function userWithRole(School $school, string $roleKey, string $email): User
    {
        $user = User::create(['school_id' => $school->id, 'name' => $email, 'email' => $email, 'password' => 'Password123']);
        $user->roles()->attach(Role::withoutGlobalScopes()->where('school_id', $school->id)->where('key', $roleKey)->value('id'));

        return $user;
    }
}
