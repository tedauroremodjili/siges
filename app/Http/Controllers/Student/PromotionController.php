<?php

namespace App\Http\Controllers\Student;

use App\Application\Grading\ClassResultsService;
use App\Application\Student\PromotionService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Student\Models\Enrollment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** End-of-year promotion/repeat decisions, suggested from the annual results. */
class PromotionController extends Controller
{
    public function index(Request $request, ClassResultsService $results, PromotionService $promotions)
    {
        $year = $this->year($request);
        $classes = SchoolClass::active()->orderBy('name')->get();
        $class = $request->filled('class_id') ? SchoolClass::findOrFail($request->integer('class_id')) : null;
        $rows = collect();
        $nextYear = AcademicYear::where('starts_on', '>', $year->starts_on)->orderBy('starts_on')->first();

        if ($class) {
            $r = $results->compute($this->school(), $class, $year, null, true);
            $passMark = (float) $this->school()->setting('pass_mark');
            $rows = Enrollment::with('student')->where('academic_year_id', $year->id)->where('class_id', $class->id)
                ->whereIn('status', ['active', 'completed', 'transferred', 'left'])->get()
                ->sortBy(fn ($e) => $e->student->last_name)
                ->map(function ($e) use ($r, $promotions, $passMark, $class) {
                    $avg = $r['students'][$e->student_id]['general'] ?? null;

                    return ['enrollment' => $e, 'average' => $avg, 'rank' => $r['students'][$e->student_id]['rank'] ?? null,
                        'suggestion' => $promotions->suggest($avg, $passMark, $class->nextClass)];
                });
        }

        return view('students.promotions', compact('year', 'classes', 'class', 'rows', 'nextYear'));
    }

    public function store(Request $request, PromotionService $promotions)
    {
        $data = $request->validate([
            'decisions' => ['required', 'array'],
            'decisions.*.decision' => ['nullable', Rule::in(Enrollment::DECISIONS)],
            'decisions.*.target_class_id' => ['nullable', tenant_exists('classes')],
            'decisions.*.average' => ['nullable', 'numeric'],
            'next_year_id' => ['nullable', tenant_exists('academic_years')],
        ]);
        $decisions = array_filter($data['decisions'], fn ($d) => ! empty($d['decision']));
        $count = $promotions->apply($decisions, $data['next_year_id'] ? AcademicYear::find($data['next_year_id']) : null);

        return $this->done(__(':count decision(s) recorded.', ['count' => $count]));
    }
}
