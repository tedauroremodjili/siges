<?php

namespace App\Application\Finance;

use App\Application\Shared\SequenceGenerator;
use App\Domain\Finance\Models\FeeStructure;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\Receipt;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Domain\Student\Models\Enrollment;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
        private readonly Outbox $outbox,
    ) {}

    /** Create or complete the invoice of an enrolment from the applicable fee structures. */
    public function invoiceEnrollment(Enrollment $enrollment): ?Invoice
    {
        $structures = FeeStructure::with('feeType')
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where(fn ($q) => $q->whereNull('class_id')->orWhere('class_id', $enrollment->class_id))
            ->get();

        if ($structures->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($enrollment, $structures) {
            $invoice = Invoice::where('student_enrollment_id', $enrollment->id)->first();
            if (! $invoice) {
                $school = $this->tenant->require();
                $year = $enrollment->academicYear;
                $seq = $this->sequences->next($school->id, 'invoice:'.$year->name);
                $invoice = Invoice::create([
                    'academic_year_id' => $enrollment->academic_year_id,
                    'student_id' => $enrollment->student_id,
                    'student_enrollment_id' => $enrollment->id,
                    'number' => sprintf('%s-%s-%05d', $school->setting('invoice_prefix'), $year->startYear(), $seq),
                    'issued_on' => now()->toDateString(),
                ]);
            }
            $existing = $invoice->items()->pluck('fee_type_id')->all();
            foreach ($structures as $s) {
                // Class-specific amount wins over the "all classes" amount for the same fee type.
                if (in_array($s->fee_type_id, $existing, true)) {
                    continue;
                }
                $specific = $structures->first(fn ($x) => $x->fee_type_id === $s->fee_type_id && $x->class_id !== null);
                $use = $specific ?? $s;
                $invoice->items()->create([
                    'fee_type_id' => $use->fee_type_id, 'label' => $use->feeType->name,
                    'amount' => $use->amount, 'due_on' => $use->due_on,
                ]);
                $existing[] = $use->fee_type_id;
            }
            $invoice->refreshTotals();

            return $invoice;
        });
    }

    public function recordPayment(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);

            if ($invoice->status === 'cancelled') {
                throw new BusinessRuleViolation(__('This invoice is cancelled.'));
            }
            if ($amount <= 0) {
                throw new BusinessRuleViolation(__('The amount must be positive.'));
            }
            if ($amount > $invoice->balance() + 0.001) {
                throw new BusinessRuleViolation(__('The amount exceeds the balance due (:balance).', ['balance' => number_format($invoice->balance(), 2)]));
            }

            $payment = Payment::create([
                'student_invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'amount' => $amount,
                'paid_on' => $data['paid_on'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'reason' => $data['reason'] ?? null,
                'received_by' => auth()->id(),
            ]);

            $school = $this->tenant->require();
            $seq = $this->sequences->next($school->id, 'receipt:'.now()->format('Y'));
            $receipt = Receipt::create([
                'payment_id' => $payment->id,
                'number' => sprintf('%s-%s-%06d', $school->setting('receipt_prefix'), now()->format('Y'), $seq),
            ]);

            $invoice->refreshTotals();
            $this->audit->log('payment.recorded', $payment, ['amount' => $amount, 'receipt' => $receipt->number]);
            $this->outbox->record('payment.recorded', [
                'student_id' => $invoice->student_id, 'amount' => number_format($amount, 2), 'receipt' => $receipt->number,
            ]);

            return $payment;
        });
    }

    public function cancelPayment(Payment $payment, string $reason): void
    {
        if ($payment->status === 'cancelled') {
            throw new BusinessRuleViolation(__('This payment is already cancelled.'));
        }
        DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'status' => 'cancelled', 'cancelled_by' => auth()->id(), 'cancelled_at' => now(), 'cancel_reason' => $reason,
            ]);
            $payment->invoice->refreshTotals();
            $this->audit->log('payment.cancelled', $payment, ['amount' => $payment->amount, 'reason' => $reason]);
        });
    }
}
