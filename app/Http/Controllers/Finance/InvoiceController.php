<?php

namespace App\Http\Controllers\Finance;

use App\Application\Finance\BillingService;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Finance\Models\Payment;
use App\Domain\Student\Models\Enrollment;
use App\Http\Controllers\Controller;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);
        $invoices = Invoice::with('student', 'enrollment.schoolClass')
            ->where('academic_year_id', $year->id)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->class_id, fn ($q, $c) => $q->whereHas('enrollment', fn ($e) => $e->where('class_id', $c)))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'ilike', "%$s%")
                ->orWhereHas('student', fn ($st) => $st->where('last_name', 'ilike', "%$s%")->orWhere('first_name', 'ilike', "%$s%")->orWhere('matricule', 'ilike', "%$s%"))))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('finance.invoices', ['invoices' => $invoices, 'year' => $year, 'classes' => SchoolClass::active()->orderBy('name')->get()]);
    }

    /** Create/complete invoices for every active enrolment of the year (after fee changes). */
    public function generate(Request $request, BillingService $billing)
    {
        $year = $this->year($request);
        $count = 0;
        foreach (Enrollment::with('academicYear')->where('academic_year_id', $year->id)->where('status', 'active')->get() as $enrollment) {
            if ($billing->invoiceEnrollment($enrollment)) {
                $count++;
            }
        }

        return $this->done(__(':count invoice(s) generated or updated.', ['count' => $count]));
    }

    public function show(Invoice $invoice)
    {
        return view('finance.invoice', ['invoice' => $invoice->load('student', 'enrollment.schoolClass', 'items', 'payments.receipt', 'payments.receiver', 'academicYear')]);
    }

    public function pay(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $payment = $billing->recordPayment($invoice, $data);

        return back()->with('success', __('Payment recorded. Receipt :n.', ['n' => $payment->receipt->number]))->with('receipt_id', $payment->id);
    }

    public function cancel(Request $request, Payment $payment, BillingService $billing)
    {
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:255']]);
        $billing->cancelPayment($payment, $data['cancel_reason']);

        return $this->done('Payment cancelled.');
    }

    public function receipt(Payment $payment, PdfRenderer $pdf)
    {
        $payment->load('receipt', 'student', 'invoice.enrollment.schoolClass', 'receiver');

        return $pdf->download('pdf.receipt', ['payment' => $payment, 'school' => $this->school()], 'receipt-'.$payment->receipt->number.'.pdf');
    }
}
