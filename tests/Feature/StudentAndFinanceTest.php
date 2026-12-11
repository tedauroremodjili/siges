<?php

namespace Tests\Feature;

use App\Application\Finance\BillingService;
use App\Application\Student\EnrollmentService;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Student;

class StudentAndFinanceTest extends SeededTestCase
{
    public function test_seeded_matricules_follow_the_configured_formats_and_are_unique(): void
    {
        $this->greenfield();
        $this->assertSame(90, Student::distinct()->count('matricule'));
        $this->assertSame(90, Enrollment::distinct()->count('annual_matricule'));
        $this->assertMatchesRegularExpression('/^GSS-[A-Z]{2}26-\d{4}$/', Student::first()->matricule);
        $this->assertMatchesRegularExpression('/^2026-2027-\d{4}$/', Enrollment::first()->annual_matricule);
    }

    public function test_registration_assigns_next_matricules_and_bills_the_student(): void
    {
        $this->greenfield();
        $student = app(EnrollmentService::class)->register(
            ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'gender' => 'F', 'birth_date' => '2012-01-01'],
            ['full_name' => 'Parent Lovelace', 'relationship' => 'Mother'],
            $this->year(), $this->cls('Grade 9'),
        );

        $this->assertMatchesRegularExpression('/^GSS-LA26-\d{4}$/', $student->matricule);
        $enrollment = $student->enrollments()->first();
        $this->assertSame('2026-2027-0091', $enrollment->annual_matricule);
        $this->assertSame(1, $student->guardians()->count());
        $this->assertGreaterThan(0, Invoice::where('student_id', $student->id)->value('total'));
    }

    public function test_a_student_cannot_be_enrolled_twice_in_the_same_year(): void
    {
        $this->greenfield();
        $student = Student::first();
        $this->expectException(BusinessRuleViolation::class);
        app(EnrollmentService::class)->enroll($student, $this->year(), $this->cls('Grade 9'));
    }

    public function test_class_capacity_is_enforced(): void
    {
        $this->greenfield();
        $class = $this->cls('Grade 10');
        $class->update(['capacity' => 35]); // already 35 students
        $this->expectException(BusinessRuleViolation::class);
        app(EnrollmentService::class)->register(['first_name' => 'X', 'last_name' => 'Y', 'gender' => 'M'], null, $this->year(), $class);
    }

    public function test_partial_payment_overpayment_and_cancellation(): void
    {
        $this->greenfield();
        $billing = app(BillingService::class);
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();
        $total = $invoice->total;

        $payment = $billing->recordPayment($invoice, ['amount' => 10000, 'paid_on' => '2026-10-01', 'method' => 'cash']);
        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertEquals($total - 10000, $invoice->balance());
        $this->assertNotNull($payment->receipt);
        $this->assertStringStartsWith('RCT-', $payment->receipt->number);

        try {
            $billing->recordPayment($invoice, ['amount' => $invoice->balance() + 1, 'paid_on' => '2026-10-02', 'method' => 'cash']);
            $this->fail('Overpayment must be refused');
        } catch (BusinessRuleViolation) {
        }

        $billing->recordPayment($invoice, ['amount' => $invoice->balance(), 'paid_on' => '2026-10-03', 'method' => 'bank_transfer']);
        $this->assertSame('paid', $invoice->fresh()->status);

        $billing->cancelPayment($payment, 'Cheque bounced');
        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertEquals(10000, $invoice->balance());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.cancelled']);
    }

    public function test_payment_through_http_and_receipt_pdf(): void
    {
        $this->greenfield();
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();

        $this->actingAs($this->user('accountant@greenfield.test'))
            ->post(route('invoices.pay', $invoice), ['amount' => 5000, 'paid_on' => '2026-10-01', 'method' => 'mobile_money'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $payment = $invoice->payments()->firstOrFail();
        $this->get(route('payments.receipt', $payment))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
