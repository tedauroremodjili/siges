<?php

namespace App\Domain\Assessment\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeHistory extends Model
{
    use BelongsToSchool;

    public const UPDATED_AT = null;

    protected $fillable = ['school_id', 'grade_id', 'old_mark', 'new_mark', 'old_status', 'new_status', 'reason', 'changed_by'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
