<?php

namespace Tests\Feature;

use App\Application\Examination\ExamAllocationService;
use App\Application\Finance\BillingService;
use App\Application\Report\ReportCardService;
use App\Domain\Finance\Models\Invoice;
use Illuminate\Support\Facades\Route;

/** Opens every GET page of the application and checks none of them fails. */
class SmokeTest extends SeededTestCase
{
    private function prepare(): void
    {
        $school = $this->greenfield();
        app(ExamAllocationService::class)->allocate(\App\Domain\Examination\Models\ExamSession::first(), 'balanced', 1);
        app(ReportCardService::class)->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $this->admin());
        app(BillingService::class)->recordPayment(Invoice::first(), ['amount' => 1000, 'paid_on' => '2026-10-01', 'method' => 'cash']);
    }

    /** @return array<string,string> uri => route name, with parameters filled from the demo data */
    private function pages(bool $platform = false): array
    {
        $models = [
            'academic_year' => \App\Domain\Academic\Models\AcademicYear::class,
            'school' => \App\Domain\School\Models\School::class,
            'assessment' => \App\Domain\Assessment\Models\Assessment::class,
            'class' => \App\Domain\Academic\Models\SchoolClass::class,
            'exam' => \App\Domain\Examination\Models\ExamSession::class,
            'room' => \App\Domain\Examination\Models\ExamRoom::class,
            'invoice' => \App\Domain\Finance\Models\Invoice::class,
            'payment' => \App\Domain\Finance\Models\Payment::class,
            'reportCard' => \App\Domain\Report\Models\ReportCard::class,
            'role' => \App\Domain\Identity\Models\Role::class,
            'staff' => \App\Domain\Staff\Models\StaffMember::class,
            'student' => \App\Domain\Student\Models\Student::class,
            'subject' => \App\Domain\Academic\Models\Subject::class,
            'user' => \App\Domain\Identity\Models\User::class,
            'workflow' => \App\Domain\Assessment\Models\AssessmentWorkflow::class,
        ];
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! in_array('GET', $route->methods(), true) || str_starts_with($name, 'portal.') || in_array($name, ['login', 'storage.local'], true)) {
                continue;
            }
            if (str_starts_with($route->uri(), '_') || str_starts_with($route->uri(), 'up')) {
                continue;
            }
            $params = [];
            foreach ($route->parameterNames() as $param) {
                if ($param === 'sheet') {
                    $params[$param] = $name === 'exams.room.pdf' ? 'attendance' : 'general';
                } elseif ($param === 'user') {
                    $params[$param] = $this->admin()->id;
                } elseif ($param === 'exam') {
                    // An exam whose plan is not validated yet: a validated one is locked (no edit page).
                    $params[$param] = \App\Domain\Examination\Models\ExamSession::whereIn('status', ['draft', 'allocated'])->orderBy('id')->value('id');
                } elseif (isset($models[$param]) && ($id = $models[$param]::query()->value('id'))) {
                    $params[$param] = $id;
                } else {
                    continue 2; // no data for this page (e.g. documents)
                }
            }
            if (in_array($name, ['results.index', 'results.export', 'report-cards.index', 'report-cards.class-pdf'], true)) {
                $params += ['class_id' => $this->cls('Grade 8')->id, 'period_id' => $this->term1()->id];
            }
            if ($name === 'timetable.pdf') {
                $params += ['view' => 'class', 'id' => \App\Domain\Academic\Models\SchoolClass::query()->value('id')];
            }
            $pages[route($name, $params, false)] = $name;
        }

        return $pages;
    }

    /** Validated assessments are locked: their edit page is expected to be forbidden. */
    // password.first only shows to users holding a temporary password; others go to the dashboard.
    private const EXPECTED = ['assessments.edit' => 403, 'password.first' => 302];

    private function visitAll(array $pages): void
    {
        foreach ($pages as $uri => $name) {
            if (str_starts_with($name, 'admin.')) {
                continue;
            }
            $response = $this->get($uri);
            $this->assertSame(self::EXPECTED[$name] ?? 200, $response->getStatusCode(), "GET $uri ($name) returned {$response->getStatusCode()}"
                .(isset($response->baseResponse->exception) ? ': '.$response->baseResponse->exception->getMessage() : ''));
        }
    }

    public function test_every_page_opens_for_the_promoter(): void
    {
        $this->prepare();
        $pages = $this->pages();
        $this->assertGreaterThan(60, count($pages));

        $this->actingAs($this->admin());
        $this->visitAll($pages);
    }

    public function test_every_page_opens_in_french(): void
    {
        $this->prepare();
        $director = $this->user('director@greenfield.test');
        $director->roles()->sync([\App\Domain\Identity\Models\Role::where('key', 'promoter')->value('id')]);
        $this->actingAs($director->fresh());

        $this->visitAll($this->pages());
    }

    public function test_platform_pages_open_for_the_super_administrator(): void
    {
        $super = $this->user('superadmin@siges.test');
        $this->actingAs($super);
        foreach (['dashboard', 'admin.schools.index', 'admin.schools.create', 'profile', 'notifications'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $school = \App\Domain\School\Models\School::first();
        $this->get(route('admin.schools.edit', $school))->assertOk();

        // School pages belong to the school's own administrators.
        foreach (['students.index', 'report-cards.index', 'finance.reports', 'settings'] as $name) {
            $this->get(route($name))->assertRedirect(route('admin.schools.index'));
        }
    }
}
