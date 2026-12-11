<?php

namespace App\Domain\Localization\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One revision of a translation; previous revisions are kept (is_current = false). */
class TranslationRecord extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'translatable_type', 'translatable_id', 'field', 'source_locale', 'target_locale',
        'translated_text', 'is_machine', 'is_validated', 'translated_by', 'validated_by', 'revision', 'is_current',
    ];

    protected $casts = ['is_machine' => 'boolean', 'is_validated' => 'boolean', 'is_current' => 'boolean'];

    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function translator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'translated_by');
    }
}
