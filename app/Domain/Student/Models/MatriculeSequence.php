<?php

namespace App\Domain\Student\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class MatriculeSequence extends Model
{
    use BelongsToSchool;

    protected $table = 'student_matricule_sequences';

    protected $fillable = ['school_id', 'scope', 'last_value'];
}
