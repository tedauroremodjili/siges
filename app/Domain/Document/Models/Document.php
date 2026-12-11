<?php

namespace App\Domain\Document\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Files are stored on a private disk and only served through an authorised controller. */
class Document extends Model
{
    use BelongsToSchool;

    public const CATEGORIES = ['administrative', 'identity', 'academic', 'medical', 'financial', 'other'];

    protected $fillable = ['school_id', 'documentable_type', 'documentable_id', 'title', 'category', 'disk', 'path', 'mime', 'size', 'version', 'uploaded_by'];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
