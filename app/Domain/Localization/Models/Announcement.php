<?php

namespace App\Domain\Localization\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Announcement extends Model
{
    use BelongsToSchool;

    public const AUDIENCES = ['all', 'staff', 'students', 'parents'];

    protected $fillable = ['school_id', 'title', 'body', 'source_locale', 'audience', 'author_id', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function translations(): MorphMany
    {
        return $this->morphMany(TranslationRecord::class, 'translatable');
    }

    /** Text in the requested locale; the original is never modified. */
    public function localized(string $field, string $locale): string
    {
        if ($locale === $this->source_locale) {
            return $this->{$field};
        }
        $t = $this->translations->first(fn ($r) => $r->field === $field && $r->target_locale === $locale && $r->is_current);

        return $t?->translated_text ?? $this->{$field};
    }
}
