<?php

namespace App\Http\Controllers\Student;

use App\Application\Student\StudentAccountService;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Student\Models\Enrollment;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Access slips of a class: one cut-out slip per student with the matricule and a
 * temporary password, to hand out in class. Students who never signed in get a new
 * password each time the slips are printed; the others keep the one they chose.
 */
class AccessSlipController extends Controller
{
    public function __invoke(Request $request, SchoolClass $class, StudentAccountService $accounts, PdfRenderer $pdf, AuditLogger $audit)
    {
        $data = $request->validate(['renew_all' => ['nullable', 'boolean']]);
        $year = $this->year($request);
        $students = Enrollment::with('student')->where('class_id', $class->id)->where('academic_year_id', $year->id)
            ->where('status', 'active')->get()->pluck('student')->sortBy(fn ($s) => $s->last_name.' '.$s->first_name)->values();

        $slips = DB::transaction(fn () => $accounts->issueSlips($students, (bool) ($data['renew_all'] ?? false)));
        $audit->log('student.access_slips_printed', $class, [
            'year' => $year->name,
            'created' => collect($slips)->where('state', 'created')->count(),
            'renewed' => collect($slips)->where('state', 'renewed')->count(),
        ]);

        return $pdf->download('pdf.student-access-slips', [
            'school' => $this->school(), 'class' => $class, 'year' => $year, 'slips' => $slips,
            'url' => route('login', ['tab' => 'student']),
        ], 'access-'.str($class->name)->slug().'.pdf');
    }
}
