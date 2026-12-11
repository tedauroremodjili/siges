<?php

namespace App\Domain\Finance\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'payment_id', 'number'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
