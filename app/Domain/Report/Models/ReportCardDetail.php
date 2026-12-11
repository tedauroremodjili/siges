<?php

namespace App\Domain\Report\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCardDetail extends Model
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    public $timestamps = false;

    protected $fillable = ['report_card_id', 'subject_id', 'subject_name', 'coefficient', 'category_averages', 'average', 'weighted_points', 'rank', 'teacher_name', 'appreciation'];

    protected $casts = ['category_averages' => 'array', 'average' => 'float', 'coefficient' => 'float', 'weighted_points' => 'float'];
}
