<?php

namespace App\Http\Controllers;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Finance\Models\Invoice;
use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\Models\User;
use App\Domain\Localization\Models\Announcement;
use App\Domain\Report\Models\ReportCard;
use App\Domain\School\Models\School;
use App\Domain\Shared\Models\AuditLog;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Student;
use App\Domain\Timetable\Models\TimetableEntry;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // The super administrator's home is the platform.
        if ($user->isSuperAdmin()) {
            return view('dashboard.platform', [
                'schools' => School::withCount('users')->orderBy('name')->get(),
                'stats' => [
                    'schools' => School::count(),
                    'active' => School::where('is_active', true)->count(),
                    'users' => User::count(),
                    'students' => Student::withoutGlobalScopes()->count(),
                ],
                'activity' => AuditLog::withoutGlobalScopes()->with('user')->latest('created_at')->limit(10)->get(),
            ]);
        }

        if (! $user->isSuperAdmin() && $user->can('portal.view') && ! $user->can('students.view')) {
            return redirect()->route('portal.index');
        }

        $year = AcademicYear::where('status', 'active')->first();
        $announcements = ! $this->school()->moduleEnabled('services') ? null : Announcement::with('translations')->whereNotNull('published_at')->latest('published_at')->limit(5)->get();

        $data = ['year' => $year, 'announcements' => $announcements, 'teacher' => null];

        $staff = $user->staffMember;
        if ($staff && $this->school()->moduleEnabled('exams')) {
            // Exam rooms this staff member supervises (validated plans only).
            $data['supervisions'] = \App\Domain\Examination\Models\ExamRoom::with('session', 'classroom')->withCount('allocations')
                ->where('supervisor_id', $staff->id)
                ->whereHas('session', fn ($q) => $q->whereIn('status', ['validated', 'completed'])->where('held_on', '>=', today()))
                ->get()->sortBy(fn ($r) => $r->session->held_on->toDateString().$r->session->starts_at)->values();
        }
        if ($staff && $staff->is_teacher && $year) {
            $data['teacher'] = [
                'assignments' => TeacherAssignment::with('schoolClass', 'subject')->where('academic_year_id', $year->id)->where('staff_member_id', $staff->id)->get(),
                'today' => TimetableEntry::with('schoolClass', 'subject', 'classroom')->where('academic_year_id', $year->id)
                    ->where('staff_member_id', $staff->id)->where('day_of_week', now()->dayOfWeekIso)->orderBy('starts_at')->get(),
                'drafts' => Assessment::with('schoolClass', 'subject')->where('staff_member_id', $staff->id)->where('status', 'draft')->latest()->limit(10)->get(),
            ];
        }

        if ($year && $user->can('students.view')) {
            $data['stats'] = [
                'students' => Enrollment::where('academic_year_id', $year->id)->where('status', 'active')->count(),
                'teachers' => StaffMember::teachers()->count(),
                'classes' => SchoolClass::active()->count(),
                'assessments_open' => Assessment::where('academic_year_id', $year->id)->whereIn('status', ['draft', 'submitted'])->count(),
                'pending_validation' => Assessment::where('academic_year_id', $year->id)->where('status', 'submitted')->count(),
                'exams' => ExamSession::where('academic_year_id', $year->id)->where('held_on', '>=', today())->count(),
                'cards_published' => ReportCard::where('academic_year_id', $year->id)->where('is_current', true)->where('status', 'published')->count(),
                'cards_pending' => ReportCard::where('academic_year_id', $year->id)->where('is_current', true)->whereIn('status', ['submitted', 'validated', 'approved'])->count(),
            ];
            $data['byClass'] = SchoolClass::active()->withCount(['enrollments as students_count' => fn ($q) => $q->where('academic_year_id', $year->id)->where('status', 'active')])
                ->orderBy('name')->get();
            $data['upcomingExams'] = ExamSession::with('subjects')->where('academic_year_id', $year->id)->where('held_on', '>=', today())->orderBy('held_on')->orderBy('starts_at')->limit(6)->get();
        }

        if ($year && $user->can('finance.view')) {
            $data['finance'] = [
                'billed' => Invoice::where('academic_year_id', $year->id)->where('status', '!=', 'cancelled')->sum('total'),
                'collected' => Invoice::where('academic_year_id', $year->id)->where('status', '!=', 'cancelled')->sum('paid'),
                'today' => Payment::where('status', 'valid')->whereDate('paid_on', today())->sum('amount'),
                'debtors' => Invoice::where('academic_year_id', $year->id)->whereIn('status', ['unpaid', 'partial'])->count(),
            ];
        }

        return view('dashboard.school', $data);
    }
}
