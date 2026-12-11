<?php

namespace App\Application\Shared;

use App\Domain\Student\Models\MatriculeSequence;
use Illuminate\Support\Facades\DB;

/** Row-locked per-school counters (shared by invoices, receipts...). */
class SequenceGenerator
{
    public function next(int $schoolId, string $scope): int
    {
        return DB::transaction(function () use ($schoolId, $scope) {
            MatriculeSequence::withoutGlobalScopes()->insertOrIgnore([
                'school_id' => $schoolId, 'scope' => $scope, 'last_value' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = MatriculeSequence::withoutGlobalScopes()->where('school_id', $schoolId)->where('scope', $scope)->lockForUpdate()->first();
            $row->update(['last_value' => $row->last_value + 1]);

            return $row->last_value;
        });
    }
}
