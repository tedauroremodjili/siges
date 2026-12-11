<?php

namespace App\Domain\Finance\Models;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Amount of a fee type for a year, for one class or (class null) all classes. */
class FeeStructure extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'fee_type_id', 'class_id', 'amount', 'due_on'];

    protected $casts = ['amount' => 'float', 'due_on' => 'date'];

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
