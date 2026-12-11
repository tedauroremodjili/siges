<?php

namespace App\Domain\Report\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardApproval extends Model
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    public const UPDATED_AT = null;

    protected $fillable = ['report_card_id', 'from_status', 'to_status', 'user_id', 'comment'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
