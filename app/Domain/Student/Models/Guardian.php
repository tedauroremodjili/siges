<?php

namespace App\Domain\Student\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guardian extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'user_id', 'full_name', 'relationship', 'phone', 'email', 'address', 'occupation'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')->withPivot('is_primary');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
