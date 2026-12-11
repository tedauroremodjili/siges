<?php

namespace App\Domain\Finance\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use BelongsToSchool;

    public const METHODS = ['cash', 'bank_transfer', 'mobile_money', 'cheque', 'card'];

    protected $fillable = [
        'school_id', 'student_invoice_id', 'student_id', 'amount', 'paid_on', 'method', 'reference', 'reason',
        'status', 'received_by', 'cancelled_by', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = ['amount' => 'float', 'paid_on' => 'date', 'cancelled_at' => 'datetime'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'student_invoice_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
