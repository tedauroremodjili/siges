<?php

namespace App\Application\Grading;

use App\Application\Assessment\WorkflowResolver;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Academic\Models\TeachingUnit;
use App\Domain\Grading\AverageCalculator;
use App\Domain\Grading\CreditCalculator;
use App\Domain\School\Models\School;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Student\Models\Enrollment;

/**
 * Loads marks for a class and period, applies the configured rules through the
 * pure AverageCalculator, and returns averages, ranks and statistics.
 */
class ClassResultsService
{
    public function __construct(private readonly WorkflowResolver $workflows) {}

    /**
     * @param  bool  $validatedOnly  only marks of validated/published assessments count (official results)
     */
    public function compute(School $school, SchoolClass $class, AcademicYear $year, ?AcademicPeriod $period, bool $validatedOnly = true): array
    {
        $calculator = new AverageCalculator(
            $school->scale(),
            $school->setting('absence_rule'),
            (int) $school->setting('average_decimals'),
        );
        $ranking = $school->setting('ranking');

        $enrollments = Enrollment::with('student')
            ->where('academic_year_id', $year->id)->where('class_id', $class->id)
            ->whereIn('status', ['active', 'completed'])
            ->get()
            ->sortBy(fn ($e) => $e->student->last_name.' '.$e->student->first_name);

        $assessments = Assessment::with('grades', 'subject')
            ->where('academic_year_id', $year->id)->where('class_id', $class->id)
            ->when($period, fn ($q) => $q->where('academic_period_id', $period->id))
            ->when($validatedOnly, fn ($q) => $q->whereIn('status', ['validated', 'published']))
            ->get();

        // Subjects: those configured for the class this year, plus any subject that has marks.
        $classSubjects = ClassSubject::with('subject')->where('academic_year_id', $year->id)->where('class_id', $class->id)->get();
        $subjects = [];
        foreach ($classSubjects as $cs) {
            $subjects[$cs->subject_id] = ['id' => $cs->subject_id, 'name' => $cs->subject->name, 'code' => $cs->subject->code, 'coefficient' => (float) $cs->coefficient];
        }
        foreach ($assessments->pluck('subject')->unique('id') as $subject) {
            $subjects[$subject->id] ??= ['id' => $subject->id, 'name' => $subject->name, 'code' => $subject->code, 'coefficient' => (float) $subject->coefficient];
        }

        $teachers = TeacherAssignment::with('teacher')->where('academic_year_id', $year->id)->where('class_id', $class->id)
            ->get()->mapWithKeys(fn ($a) => [$a->subject_id => $a->teacher?->full_name]);

        $categories = AssessmentCategory::pluck('code', 'id');

        foreach ($subjects as $sid => &$subject) {
            $subject['teacher'] = $teachers[$sid] ?? null;
            $subject['rules'] = $this->workflows->rules($year->id, $class->educational_level_id, $class->id, $sid);
            $subject['rules']['categories'] = collect($subject['rules']['weights'])
                ->mapWithKeys(fn ($w, $cid) => [$categories[$cid] ?? (string) $cid => $w])->all();
        }
        unset($subject);

        $bySubject = $assessments->groupBy('subject_id');

        $students = [];
        foreach ($enrollments as $enrollment) {
            $sid = $enrollment->student_id;
            $row = ['student' => $enrollment->student, 'enrollment' => $enrollment, 'subjects' => []];
            foreach ($subjects as $subjectId => $subject) {
                $grades = [];
                foreach ($bySubject->get($subjectId, collect()) as $assessment) {
                    $grade = $assessment->grades->firstWhere('student_id', $sid);
                    if (! $grade) {
                        continue;
                    }
                    $grades[] = [
                        'category_id' => $assessment->assessment_category_id,
                        'coefficient' => (float) $assessment->coefficient,
                        'max_mark' => (float) $assessment->max_mark,
                        'mark' => $grade->mark,
                        'status' => $grade->status,
                    ];
                }
                $result = $calculator->subjectAverage($grades, $subject['rules']['weights']);
                $row['subjects'][$subjectId] = [
                    'average' => $result['average'],
                    'categories' => collect($result['categories'])->mapWithKeys(fn ($v, $cid) => [$categories[$cid] ?? (string) $cid => $v])->all(),
                    'coefficient' => $subject['coefficient'],
                    'points' => $result['average'] !== null ? round($result['average'] * $subject['coefficient'], 2) : null,
                ];
            }
            $general = $calculator->generalAverage(array_values($row['subjects']));
            $row['general'] = $general['average'];
            $row['points'] = $general['points'];
            $row['coefficients'] = $general['coefficients'];
            $students[$sid] = $row;
        }

        // Ranks per subject and overall.
        foreach (array_keys($subjects) as $subjectId) {
            $ranks = AverageCalculator::rank(array_map(fn ($r) => $r['subjects'][$subjectId]['average'], $students), $ranking);
            foreach ($ranks as $sid => $rank) {
                $students[$sid]['subjects'][$subjectId]['rank'] = $rank;
            }
        }
        $generalRanks = AverageCalculator::rank(array_map(fn ($r) => $r['general'], $students), $ranking);
        foreach ($generalRanks as $sid => $rank) {
            $students[$sid]['rank'] = $rank;
        }

        $stats = $calculator->statistics(array_map(fn ($r) => $r['general'], $students), (float) $school->setting('pass_mark'));
        foreach ($subjects as $subjectId => &$subject) {
            $subject['stats'] = $calculator->statistics(array_map(fn ($r) => $r['subjects'][$subjectId]['average'], $students), (float) $school->setting('pass_mark'));
        }
        unset($subject);

        $units = $this->creditUnits($school, $class, $year, $period);
        if ($units !== []) {
            $credits = new CreditCalculator((float) $school->setting('pass_mark'), (bool) $school->setting('ue_compensation'), (int) $school->setting('average_decimals'));
            foreach ($students as $sid => &$row) {
                $evaluation = $credits->evaluate(
                    array_map(fn ($u) => $u['rules'], $units),
                    array_map(fn ($s) => $s['average'], $row['subjects']),
                    $row['general'],
                );
                $row['units'] = $evaluation['units'];
                $row['credits_earned'] = $evaluation['credits_earned'];
                $row['credits_total'] = $evaluation['credits_total'];
                $row['all_units_acquired'] = $evaluation['all_acquired'];
            }
            unset($row);
        }

        return [
            'units' => $units,
            'class' => $class,
            'year' => $year,
            'period' => $period,
            'scale' => $school->scale(),
            'pass_mark' => (float) $school->setting('pass_mark'),
            'absence_rule' => $school->setting('absence_rule'),
            'ranking' => $ranking,
            'subjects' => $subjects,
            'students' => $students,
            'stats' => $stats,
            'assessment_count' => $assessments->count(),
        ];
    }

    /**
     * Teaching units (UE) of the class when the school uses the credit system.
     *
     * @return array<int,array{id:int,code:string,name:string,credits:float,period:?string,rules:array}>
     */
    private function creditUnits(School $school, SchoolClass $class, AcademicYear $year, ?AcademicPeriod $period): array
    {
        if (! $school->setting('credit_system')) {
            return [];
        }

        return TeachingUnit::with('classSubjects', 'period')
            ->where('academic_year_id', $year->id)->where('class_id', $class->id)
            ->forPeriod($period)->orderBy('position')->orderBy('code')->get()
            ->mapWithKeys(fn (TeachingUnit $u) => [$u->id => [
                'id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'credits' => $u->credits, 'period' => $u->period?->name,
                'rules' => [
                    'credits' => $u->credits, 'pass_mark' => $u->pass_mark, 'eliminatory_mark' => $u->eliminatory_mark,
                    'subjects' => $u->classSubjects->mapWithKeys(fn ($cs) => [$cs->subject_id => (float) $cs->coefficient])->all(),
                ],
            ]])->all();
    }
}
