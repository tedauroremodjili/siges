<?php

namespace App\Domain\Student\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplinaryNote extends Model
{
    use BelongsToSchool;

    protected $table = 'student_disciplinary_notes';

    protected $fillable = ['school_id', 'student_id', 'academic_year_id', 'noted_on', 'note', 'author_id'];

    protected $casts = ['noted_on' => 'date'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
