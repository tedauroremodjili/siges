<?php

namespace App\Domain\Student\Models;

use App\Domain\Document\Models\Document;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Identity\Models\User;
use App\Domain\Report\Models\ReportCard;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lifecycle: active ⇄ suspended; active → transferred | left | graduated → archived;
 * transferred / left students can be re-admitted, archived records restored.
 */
class Student extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'active' => ['suspended' => 'students.edit', 'transferred' => 'students.edit', 'left' => 'students.edit', 'graduated' => 'students.promote', 'archived' => 'students.delete'],
        'suspended' => ['active' => 'students.edit', 'transferred' => 'students.edit', 'left' => 'students.edit'],
        'transferred' => ['active' => 'students.edit', 'archived' => 'students.delete'],
        'left' => ['active' => 'students.edit', 'archived' => 'students.delete'],
        'graduated' => ['archived' => 'students.delete'],
        'archived' => ['active' => 'students.delete'],
    ];

    public const REASON_REQUIRED = ['suspended', 'transferred', 'left'];

    protected $attributes = ['status' => 'active'];

    protected $fillable = [
        'school_id', 'user_id', 'matricule', 'first_name', 'last_name', 'gender', 'birth_date', 'birth_place',
        'address', 'phone', 'email', 'photo_path', 'administrative_notes', 'status',
    ];

    protected $casts = ['birth_date' => 'date'];

    public const STATUSES = ['active', 'suspended', 'transferred', 'left', 'graduated', 'archived'];

    /** Leaving the school ends the running enrolment(s). */
    protected function afterTransition(string $from, string $to, ?string $reason): void
    {
        $enrollmentStatus = ['transferred' => 'transferred', 'left' => 'left', 'graduated' => 'completed'][$to] ?? null;
        if ($enrollmentStatus) {
            $this->enrollments()->where('status', 'active')->get()
                ->each(fn (Enrollment $e) => $e->transitionTo($enrollmentStatus, $reason, [
                    'decision' => $e->decision ?? ($to === 'graduated' ? 'graduated' : $to), 'decided_by' => auth()->id(), 'decided_at' => now(),
                ]));
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')->withPivot('is_primary');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->orderByDesc('enrolled_on');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function disciplinaryNotes(): HasMany
    {
        return $this->hasMany(DisciplinaryNote::class)->latest('noted_on');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function enrollmentFor(int $yearId): ?Enrollment
    {
        return $this->enrollments()->where('academic_year_id', $yearId)->first();
    }

    public function getFullNameAttribute(): string
    {
        return mb_strtoupper($this->last_name).' '.$this->first_name;
    }
}
