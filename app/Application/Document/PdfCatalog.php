<?php

namespace App\Application\Document;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Report\Models\ReportCard;
use App\Domain\School\Models\School;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Support\Str;

/**
 * Heavy PDFs that are produced in the background. Each type turns its stored
 * parameters into a view, its data and a file name (models are reloaded when
 * the job runs, inside the school's tenant context).
 */
class PdfCatalog
{
    public const TYPES = ['report_cards.class', 'exam.sheet'];

    /** @return array{view:string, data:array, file:string, orientation:string} */
    public function build(string $type, array $p, School $school): array
    {
        return match ($type) {
            'report_cards.class' => $this->reportCards($p, $school),
            'exam.sheet' => $this->examSheet($p, $school),
            default => throw new BusinessRuleViolation(__('Unknown document type.')),
        };
    }

    private function reportCards(array $p, School $school): array
    {
        $class = SchoolClass::findOrFail($p['class_id']);
        $cards = ReportCard::with('student', 'schoolClass.mainTeacher', 'period', 'academicYear', 'details')
            ->where('class_id', $class->id)->where('academic_year_id', $p['academic_year_id'])
            ->where('academic_period_id', $p['academic_period_id'] ?? null)->where('is_current', true)
            ->when($p['validated_only'] ?? false, fn ($q) => $q->whereIn('status', ['validated', 'approved', 'published', 'archived']))
            ->get()->sortBy(fn ($c) => $c->student->last_name.' '.$c->student->first_name)->values();
        if ($cards->isEmpty()) {
            throw new BusinessRuleViolation(__('No report card to print.'));
        }
        $period = isset($p['academic_period_id']) ? AcademicPeriod::find($p['academic_period_id'])?->name : null;

        return ['view' => 'pdf.report-card', 'data' => ['cards' => $cards, 'school' => $school], 'orientation' => 'portrait',
            'file' => 'report-cards-'.Str::slug($class->name.' '.($period ?? 'annual')).'.pdf'];
    }

    private function examSheet(array $p, School $school): array
    {
        $exam = ExamSession::with('classes', 'subjects', 'rooms.classroom', 'rooms.supervisor', 'rooms.allocations.student', 'rooms.allocations.schoolClass')
            ->findOrFail($p['exam_id']);

        return ['view' => 'pdf.exam-'.$p['sheet'], 'data' => ['exam' => $exam, 'school' => $school], 'orientation' => 'portrait',
            'file' => 'exam-'.$exam->id.'-'.$p['sheet'].'.pdf'];
    }
}
