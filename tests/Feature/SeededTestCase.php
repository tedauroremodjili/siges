<?php

namespace Tests\Feature;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Runs against the demo data set (seeded once, each test in a rolled-back transaction).
 */
abstract class SeededTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function admin(): User
    {
        return $this->user('promoter@greenfield.test');
    }

    protected function greenfield(?User $as = null): School
    {
        $school = School::where('code', 'GSS')->firstOrFail();
        $this->inSchool($school, $as ?? $this->admin());

        return $school;
    }

    protected function year(): AcademicYear
    {
        return AcademicYear::where('status', 'active')->firstOrFail();
    }

    protected function term1(): AcademicPeriod
    {
        return $this->year()->periods()->where('position', 1)->firstOrFail();
    }

    protected function cls(string $name): SchoolClass
    {
        return SchoolClass::where('name', $name)->firstOrFail();
    }
}
