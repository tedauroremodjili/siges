<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    public $timestamps = false;

    protected $fillable = ['student_invoice_id', 'fee_type_id', 'label', 'amount', 'due_on'];

    protected $casts = ['amount' => 'float', 'due_on' => 'date'];
}
