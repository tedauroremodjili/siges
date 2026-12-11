<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A paper has exactly one subject: a student cannot sit two subjects at the same time.
 * Older papers holding several subjects keep the one named in the paper's title (else
 * the first one), then the database itself refuses a second subject.
 */
return new class extends Migration
{
    public function up(): void
    {
        $several = DB::table('exam_subjects')->select('exam_session_id')
            ->groupBy('exam_session_id')->havingRaw('count(*) > 1')->pluck('exam_session_id');

        foreach ($several as $sessionId) {
            $title = mb_strtolower((string) DB::table('exam_sessions')->where('id', $sessionId)->value('name'));
            $subjects = DB::table('exam_subjects')->join('subjects', 'subjects.id', '=', 'exam_subjects.subject_id')
                ->where('exam_session_id', $sessionId)->orderBy('subjects.id')->get(['subjects.id', 'subjects.name']);
            $keep = $subjects->first(fn ($s) => str_contains($title, mb_strtolower($s->name))) ?? $subjects->first();
            DB::table('exam_subjects')->where('exam_session_id', $sessionId)->where('subject_id', '!=', $keep->id)->delete();
        }

        Schema::table('exam_subjects', function ($table) {
            $table->unique('exam_session_id', 'exam_subjects_one_per_paper');
        });
    }

    public function down(): void
    {
        Schema::table('exam_subjects', function ($table) {
            $table->dropUnique('exam_subjects_one_per_paper');
        });
    }
};
