<?php

namespace App\Domain\Shared\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    protected $fillable = ['school_id', 'event', 'payload', 'attempts', 'processed_at', 'last_error'];

    protected $casts = ['payload' => 'array', 'processed_at' => 'datetime'];
}
