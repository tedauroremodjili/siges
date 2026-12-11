<?php

namespace Tests\Feature;

use App\Application\Assessment\WorkflowResolver;
use App\Application\Assessment\WorkflowService;
use App\Application\Examination\ExamAllocationService;
use App\Application\Grading\ClassResultsService;
use App\Application\Report\ReportCardService;
use App\Application\Timetable\ConflictChecker;
use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Assessment\Models\AssessmentWorkflow;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Report\Models\ReportCard;
use App\Domain\School\Models\School;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Timetable\Models\TimetableEntry;

class AcademicFlowTest extends SeededTestCase
{
    public function test_timetable_conflicts_are_detected(): void
    {
        $this->greenfield();
        $existing = TimetableEntry::whereNotNull('staff_member_id')->firstOrFail();
        $otherClass = \App\Domain\Academic\Models\SchoolClass::whereKeyNot($existing->class_id)->first();

        $conflicts = app(ConflictChecker::class)->check([
            'academic_year_id' => $existing->academic_year_id, 'class_id' => $otherClass->id,
            'staff_member_id' => $existing->staff_member_id, 'classroom_id' => $existing->classroom_id,
            'day_of_week' => $existing->day_of_week, 'starts_at' => '08:30', 'ends_at' => '09:30',
        ]);
        $this->assertGreaterThanOrEqual(2, count($conflicts)); // teacher + room

        $free = app(ConflictChecker::class)->check([
            'academic_year_id' => $existing->academic_year_id, 'class_id' => $existing->class_id,
            'staff_member_id' => null, 'classroom_id' => null,
            'day_of_week' => 6, 'starts_at' => '08:00', 'ends_at' => '09:00',
        ]);
        $this->assertSame([], $free);
    }

    public function test_workflows_are_versioned_and_weights_must_total_100(): void
    {
        $this->greenfield();
        $service = app(WorkflowService::class);
        $current = AssessmentWorkflow::where('is_active', true)->firstOrFail();
        $cats = AssessmentCategory::orderBy('position')->pluck('id')->all();

        try {
            $service->save($current, ['name' => 'Broken'], [['category_id' => $cats[0], 'weight' => 50], ['category_id' => $cats[1], 'weight' => 40]]);
            $this->fail('Weights must total 100');
        } catch (BusinessRuleViolation) {
        }

        $v2 = $service->save($current, ['name' => 'Default workflow'], [['category_id' => $cats[1], 'weight' => 40], ['category_id' => $cats[2], 'weight' => 60]]);
        $this->assertSame(2, $v2->version);
        $this->assertSame($current->lineage, $v2->lineage);
        $this->assertFalse($current->fresh()->is_active);
        $this->assertSame(2, AssessmentWorkflow::where('lineage', $current->lineage)->count(), 'previous version is kept');
    }

    public function test_most_specific_workflow_wins(): void
    {
        $this->greenfield();
        $class = $this->cls('Grade 8');
        $subject = \App\Domain\Academic\Models\Subject::first();
        $cat = AssessmentCategory::where('code', 'EX')->first();

        app(WorkflowService::class)->save(null, ['name' => 'Exam only', 'academic_year_id' => $this->year()->id, 'class_id' => $class->id, 'subject_id' => $subject->id], [['category_id' => $cat->id, 'weight' => 100]]);

        $resolved = app(WorkflowResolver::class)->resolve($this->year()->id, $class->educational_level_id, $class->id, $subject->id);
        $this->assertSame('Exam only', $resolved->name);
        $general = app(WorkflowResolver::class)->resolve($this->year()->id, $class->educational_level_id, $this->cls('Grade 9')->id, $subject->id);
        $this->assertSame('Default workflow', $general->name);
    }

    public function test_class_results_are_computed_and_ranked(): void
    {
        $school = $this->greenfield();
        $results = app(ClassResultsService::class)->compute($school, $this->cls('Grade 8'), $this->year(), $this->term1());

        $this->assertGreaterThan(0, $results['assessment_count']);
        $this->assertCount(30, $results['students']);
        $ranks = array_filter(array_column($results['students'], 'rank'));
        $this->assertSame(1, min($ranks));
        foreach ($results['students'] as $row) {
            $this->assertTrue($row['general'] === null || ($row['general'] >= 0 && $row['general'] <= 20));
        }
    }

    public function test_report_card_lifecycle_and_correction_versioning(): void
    {
        $school = $this->greenfield();
        $admin = $this->admin();
        $service = app(ReportCardService::class);
        $class = $this->cls('Grade 8');

        $counts = $service->generate($school, $class, $this->year(), $this->term1(), $admin);
        $this->assertSame(30, $counts['created']);
        $this->assertSame(30, $service->generate($school, $class, $this->year(), $this->term1(), $admin)['regenerated']);

        $card = ReportCard::where('class_id', $class->id)->where('is_current', true)->firstOrFail();
        $this->assertNotEmpty($card->snapshot);

        foreach (['submitted', 'validated', 'approved', 'published'] as $to) {
            $service->transition($card->fresh(), $to, $admin);
        }
        $card->refresh();
        $this->assertSame('published', $card->status);
        $this->assertNotNull($card->published_at);
        $this->assertSame(4, $card->approvals()->count());

        try {
            $service->transition($card, 'draft', $admin);
            $this->fail('Published card cannot go back to draft');
        } catch (BusinessRuleViolation) {
        }

        // Published cards are skipped by a normal regeneration…
        $this->assertSame(1, $service->generate($school, $class, $this->year(), $this->term1(), $admin)['skipped']);
        // …and versioned by a correction, the old version being kept.
        $counts = $service->generate($school, $class, $this->year(), $this->term1(), $admin, true);
        $this->assertSame(1, $counts['versioned']);
        $versions = ReportCard::where('student_id', $card->student_id)->where('academic_period_id', $this->term1()->id)->orderBy('version')->get();
        $this->assertSame([1, 2], $versions->pluck('version')->all());
        $this->assertSame([false, true], $versions->pluck('is_current')->all());
    }

    public function test_exam_allocation_is_balanced_reproducible_and_locked_after_validation(): void
    {
        $this->greenfield();
        $service = app(ExamAllocationService::class);
        $exam = ExamSession::firstOrFail();

        $service->allocate($exam, 'balanced', 2026);
        $first = $exam->allocations()->orderBy('exam_room_id')->orderBy('seat_number')->pluck('student_id')->all();
        $this->assertCount(90, $first);
        foreach ($exam->rooms()->withCount('allocations')->get() as $room) {
            $this->assertEquals(30, $room->allocations_count);
            $this->assertEquals(3, $room->allocations()->distinct()->count('class_id'), 'each room mixes the three classes');
        }

        $service->allocate($exam->fresh(), 'balanced', 2026);
        $this->assertSame($first, $exam->allocations()->orderBy('exam_room_id')->orderBy('seat_number')->pluck('student_id')->all());

        $service->validate($exam->fresh());
        $this->expectException(BusinessRuleViolation::class);
        $service->allocate($exam->fresh(), 'random', 1);
    }

    public function test_exam_allocation_refuses_insufficient_capacity(): void
    {
        $this->greenfield();
        $exam = ExamSession::firstOrFail();
        $exam->rooms()->first()->delete();

        $this->expectException(BusinessRuleViolation::class);
        app(ExamAllocationService::class)->allocate($exam->fresh(), 'balanced', 1);
    }

    public function test_exam_attendance_sheets_are_generated_as_pdf(): void
    {
        $this->greenfield();
        $exam = ExamSession::firstOrFail();
        app(ExamAllocationService::class)->allocate($exam, 'balanced', 5);
        $room = $exam->rooms()->first();

        $this->actingAs($this->admin());
        foreach (\App\Http\Controllers\Exam\ExamController::ROOM_DOCUMENTS as $doc) {
            $this->get(route('exams.room.pdf', [$room, $doc]))->assertOk()->assertHeader('content-type', 'application/pdf');
        }
        // Session-wide lists are generated in the background (sync queue in tests).
        foreach (\App\Http\Controllers\Exam\ExamController::DOCUMENTS as $doc) {
            $this->post(route('exams.pdf', [$exam, $doc]))->assertRedirect(route('generated-documents.index'));
            $generated = \App\Domain\Document\Models\GeneratedDocument::latest('id')->firstOrFail();
            $this->assertSame('ready', $generated->status, (string) $generated->error);
            $this->get(route('generated-documents.download', $generated))->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_published_report_card_notifies_the_parent_through_the_outbox(): void
    {
        $school = $this->greenfield();
        $admin = $this->admin();
        $parent = $this->user('parent@greenfield.test');
        $student = $parent->guardian->students()->first();
        $service = app(ReportCardService::class);
        $service->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $admin);
        $card = ReportCard::where('student_id', $student->id)->firstOrFail();
        foreach (['submitted', 'validated', 'approved', 'published'] as $to) {
            $service->transition($card->fresh(), $to, $admin);
        }

        $this->assertSame(1, $parent->notifications()->count());
        $this->actingAs($parent)->get(route('portal.index'))->assertOk()->assertSee($student->matricule);
        $this->get(route('portal.report-card', $card))->assertOk();
    }
}
