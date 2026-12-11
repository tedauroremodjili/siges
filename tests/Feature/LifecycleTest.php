<?php

namespace Tests\Feature;

use App\Application\Assessment\GradeEntryService;
use App\Application\Examination\ExamAllocationService;
use App\Application\Finance\BillingService;
use App\Application\Report\ReportCardService;
use App\Application\Student\EnrollmentService;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Report\Models\ReportCard;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Lifecycle\StatusHistory;
use App\Domain\Student\Models\Student;

class LifecycleTest extends SeededTestCase
{
    public function test_year_cannot_close_while_report_cards_are_in_validation(): void
    {
        $school = $this->greenfield();
        $service = app(ReportCardService::class);
        $service->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $this->admin());
        $card = ReportCard::firstOrFail();
        $service->transition($card, 'submitted', $this->admin());

        $this->expectException(BusinessRuleViolation::class);
        $this->year()->close();
    }

    public function test_closing_a_year_completes_enrolments_closes_periods_and_is_recorded(): void
    {
        $this->greenfield();
        $year = $this->year();
        $year->close('End of the school year');

        $year->refresh();
        $this->assertSame('closed', $year->status);
        $this->assertSame(0, $year->periods()->where('status', 'open')->count());
        $this->assertTrue($year->periods()->first()->is_closed);
        $this->assertSame(0, \App\Domain\Student\Models\Enrollment::where('academic_year_id', $year->id)->where('status', 'active')->count());
        $this->assertSame('active', $year->statusHistory()->first()->from_status);
        $this->assertSame('End of the school year', $year->statusHistory()->first()->reason);

        // A closed year accepts no more marks…
        $assessment = Assessment::where('academic_year_id', $year->id)->firstOrFail();
        try {
            app(GradeEntryService::class)->save($assessment, [], $this->admin(), 'late correction');
            $this->fail('Marks must be refused in a closed year');
        } catch (BusinessRuleViolation) {
        }
        // …cannot be reactivated, and archiving is final.
        $this->assertFalse($year->canTransitionTo('active'));
        $year->transitionTo('archived');
        $this->assertTrue($year->fresh()->isFinal());
    }

    public function test_closed_period_refuses_marks_and_reopening_needs_a_reason(): void
    {
        $this->greenfield();
        $period = $this->term1();
        $period->transitionTo('closed');
        $assessment = Assessment::where('academic_period_id', $period->id)->firstOrFail();

        try {
            app(GradeEntryService::class)->save($assessment, [], $this->admin(), 'correction');
            $this->fail('A closed period must refuse marks');
        } catch (BusinessRuleViolation) {
        }
        try {
            $period->transitionTo('open');
            $this->fail('Reopening needs a reason');
        } catch (BusinessRuleViolation) {
        }
        $period->transitionTo('open', 'Correction of a mark authorised by the director');
        $this->assertFalse($period->fresh()->is_closed);
    }

    public function test_student_lifecycle_transfer_and_readmission_keep_the_annual_matricule(): void
    {
        $this->greenfield();
        $student = Student::firstOrFail();
        $enrollment = $student->enrollments()->firstOrFail();

        try {
            $student->transitionTo('suspended');
            $this->fail('Suspension needs a reason');
        } catch (BusinessRuleViolation) {
        }

        $this->actingAs($this->admin())
            ->post(route('lifecycle.transition', ['student', $student->id]), ['to' => 'transferred', 'reason' => 'Family moved to Douala'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('transferred', $student->fresh()->status);
        $this->assertSame('transferred', $enrollment->fresh()->status);

        app(EnrollmentService::class)->enroll($student->fresh(), $this->year(), $this->cls('Grade 9'));
        $enrollment->refresh();
        $this->assertSame('active', $enrollment->status);
        $this->assertSame($this->cls('Grade 9')->id, $enrollment->class_id);
        $this->assertSame(1, $student->enrollments()->count(), 'the same enrolment is reopened');
        $this->assertSame(['active', 'transferred', 'active'], StatusHistory::where('subject_type', 'student')->where('subject_id', $student->id)
            ->orderBy('id')->pluck('to_status')->prepend('active')->all());
    }

    public function test_lifecycle_endpoint_checks_the_permission_of_each_transition(): void
    {
        $this->greenfield();
        $student = Student::firstOrFail();
        $this->actingAs($this->user('teacher@greenfield.test'))
            ->post(route('lifecycle.transition', ['student', $student->id]), ['to' => 'left', 'reason' => 'x'])->assertForbidden();
        $this->actingAs($this->admin())
            ->post(route('lifecycle.transition', ['student', $student->id]), ['to' => 'planned'])->assertForbidden();
        $this->actingAs($this->admin())
            ->post(route('lifecycle.transition', ['report_card', 1]), ['to' => 'published'])->assertNotFound();
    }

    public function test_graduated_student_cannot_be_enrolled_again(): void
    {
        $this->greenfield();
        $student = Student::firstOrFail();
        $student->transitionTo('graduated');
        $this->assertSame('completed', $student->enrollments()->first()->status);

        $this->expectException(BusinessRuleViolation::class);
        $student->transitionTo('active');
    }

    public function test_exam_unlock_needs_a_reason_and_reset_removes_the_allocation(): void
    {
        $this->greenfield();
        $exam = ExamSession::firstOrFail();
        $service = app(ExamAllocationService::class);
        $service->allocate($exam, 'balanced', 3);
        $service->validate($exam->fresh());
        $exam->refresh();
        $this->assertTrue($exam->isLocked());

        try {
            $exam->transitionTo('allocated');
            $this->fail('Unlocking needs a reason');
        } catch (BusinessRuleViolation) {
        }
        $exam->transitionTo('allocated', 'One student was moved by mistake');
        $exam->transitionTo('draft');
        $this->assertSame(0, $exam->allocations()->count());
        $this->assertNull($exam->fresh()->allocated_at);
    }

    public function test_invoice_follows_its_payments_and_cannot_be_cancelled_once_paid(): void
    {
        $this->greenfield();
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();
        app(BillingService::class)->recordPayment($invoice, ['amount' => 1000, 'paid_on' => '2026-10-01', 'method' => 'cash']);
        $invoice->refresh();
        $this->assertSame(['unpaid', 'partial'], [$invoice->statusHistory()->first()->from_status, $invoice->status]);
        $this->assertFalse($invoice->canTransitionTo('cancelled'));

        $other = Invoice::where('status', 'unpaid')->firstOrFail();
        $other->transitionTo('cancelled', 'Duplicate invoice');
        $this->assertTrue($other->fresh()->isFinal());
    }

    public function test_lifecycle_panel_is_shown_on_detail_pages(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $this->get(route('students.show', Student::first()))->assertOk()->assertSee(__('Steps and status'));
        $this->get(route('academic-years.show', $this->year()))->assertOk()->assertSee(__('Steps and status'));
        $this->get(route('exams.show', ExamSession::first()))->assertOk()->assertSee(__('Steps and status'));
    }
}
