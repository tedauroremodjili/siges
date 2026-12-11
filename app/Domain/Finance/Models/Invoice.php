<?php

namespace App\Domain\Finance\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lifecycle: unpaid → partial → paid follows the payments (system); an invoice
 * without valid payment can be cancelled (with a reason).
 */
class Invoice extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'unpaid' => ['partial' => null, 'paid' => null, 'cancelled' => 'payments.cancel'],
        'partial' => ['unpaid' => null, 'paid' => null],
        'paid' => ['partial' => null, 'unpaid' => null],
        'cancelled' => [],
    ];

    public const REASON_REQUIRED = ['cancelled'];

    protected $table = 'student_invoices';

    protected $fillable = ['school_id', 'academic_year_id', 'student_id', 'student_enrollment_id', 'number', 'total', 'paid', 'status', 'issued_on'];

    protected $casts = ['total' => 'float', 'paid' => 'float', 'issued_on' => 'date'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'student_enrollment_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'student_invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'student_invoice_id')->latest('paid_on');
    }

    public function balance(): float
    {
        return round($this->total - $this->paid, 2);
    }

    /** Recompute totals from items and valid payments (invariant: paid <= total). */
    public function refreshTotals(): void
    {
        $total = (float) $this->items()->sum('amount');
        $paid = (float) $this->payments()->where('status', 'valid')->sum('amount');
        $status = $this->status === 'cancelled' ? 'cancelled'
            : ($paid <= 0 ? 'unpaid' : ($paid + 0.001 >= $total ? 'paid' : 'partial'));
        $from = $this->status;
        $this->update(['total' => $total, 'paid' => $paid, 'status' => $status]);
        if ($from !== $status) {
            $this->recordStatusChange($from, $status);
        }
    }

    protected function guardTransition(string $from, string $to): void
    {
        if ($to === 'cancelled' && $this->payments()->where('status', 'valid')->exists()) {
            throw new BusinessRuleViolation(__('Cancel the payments of this invoice first.'));
        }
    }
}
