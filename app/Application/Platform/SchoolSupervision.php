<?php

namespace App\Application\Platform;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\School\Modules\ModuleCatalogue;
use App\Domain\Shared\Models\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What a school does in SIGES, as the Super Administrator sees it: read-only
 * figures taken straight from the school's data (no tenant is entered), the
 * use of every module, who logs in, and what needs the platform's attention.
 */
class SchoolSupervision
{
    /** Days considered as "recent" activity. */
    public const WINDOW = 30;

    /** Without any activity for so many days, a school is reported as dormant. */
    public const DORMANT_AFTER = 14;

    /**
     * Data tables showing the use of each module: module => [label, table, extra where].
     *
     * @var array<string,list<array{0:string,1:string,2?:array<string,mixed>}>>
     */
    private const USAGE = [
        'students' => [['Students', 'students'], ['Enrollments', 'student_enrollments'], ['Guardians', 'guardians']],
        'academic' => [['Classes', 'classes'], ['Subjects', 'subjects'], ['Class subjects', 'class_subjects']],
        'staff' => [['Staff members', 'staff_members'], ['Teacher assignments', 'teacher_assignments']],
        'timetable' => [['Timetable slots', 'timetable_entries'], ['Rooms', 'classrooms']],
        'assessment' => [['Assessments', 'assessments'], ['Marks entered', 'grades']],
        'exams' => [['Exam sessions', 'exam_sessions'], ['Seats allocated', 'exam_allocations']],
        'attendance' => [['Roll calls', 'attendance_sessions'], ['Attendance records', 'student_attendance_records'], ['Disciplinary notes', 'student_disciplinary_notes']],
        'report_cards' => [['Report cards', 'report_cards'], ['Published report cards', 'report_cards', ['status' => 'published']]],
        'finance' => [['Invoices', 'student_invoices'], ['Payments', 'payments'], ['Receipts', 'receipts']],
        'services' => [['Announcements', 'announcements'], ['Generated documents', 'generated_documents'], ['Messages (e-mail, SMS)', 'notification_deliveries']],
        'administration' => [['Users', 'users'], ['Roles', 'roles']],
    ];

    public function overview(School $school): array
    {
        $since = now()->subDays(self::WINDOW);
        $year = DB::table('academic_years')->where('school_id', $school->id)->where('status', 'active')->first();

        $users = User::with('roles')->where('school_id', $school->id)->get();
        $promoters = $users->filter(fn (User $u) => $u->roles->contains(fn ($r) => $r->key === Role::PROMOTER))->values();

        $lastAudit = AuditLog::where('school_id', $school->id)->max('created_at');
        $lastLogin = $users->max('last_login_at');
        $lastActivity = collect([$lastAudit, $lastLogin])->filter()->map(fn ($d) => Carbon::parse($d))->max();

        $finance = $this->finance($school, $year?->id);
        $modules = $this->modules($school, $since);

        return [
            'year' => $year,
            'since' => $since,
            'last_activity' => $lastActivity,
            'stats' => [
                'students' => DB::table('students')->where('school_id', $school->id)->where('status', 'active')->count(),
                'enrolled' => $year ? DB::table('student_enrollments')->where('school_id', $school->id)->where('academic_year_id', $year->id)->where('status', 'active')->count() : 0,
                'staff' => DB::table('staff_members')->where('school_id', $school->id)->count(),
                'teachers' => DB::table('staff_members')->where('school_id', $school->id)->where('is_teacher', true)->count(),
                'classes' => DB::table('classes')->where('school_id', $school->id)->count(),
                'users' => $users->count(),
                'users_active' => $users->where('is_active', true)->count(),
                'users_recent' => $users->filter(fn ($u) => $u->last_login_at && Carbon::parse($u->last_login_at)->gte($since))->count(),
            ],
            'finance' => $finance,
            'modules' => $modules,
            'promoters' => $promoters,
            'people' => $users->sortByDesc(fn ($u) => $u->last_login_at ? Carbon::parse($u->last_login_at)->timestamp : 0)->take(12)->values(),
            'roles' => $this->roleCounts($users),
            'timeline' => $this->timeline($school),
            'recent' => AuditLog::with('user')->where('school_id', $school->id)->latest('created_at')->limit(25)->get(),
            'deliveries' => DB::table('notification_deliveries')->where('school_id', $school->id)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'alerts' => $this->alerts($school, $year, $promoters, $lastActivity),
        ];
    }

    /** One row per module: enabled or not, its figures (total and recent) and its last use. */
    private function modules(School $school, Carbon $since): array
    {
        $rows = [];
        foreach (ModuleCatalogue::keys() as $module) {
            $figures = [];
            $last = null;
            foreach (self::USAGE[$module] ?? [] as $usage) {
                [$label, $table] = $usage;
                $query = DB::table($table)->where('school_id', $school->id)->when($usage[2] ?? null, fn ($q, $where) => $q->where($where));
                $figures[] = [
                    'label' => $label,
                    'total' => (clone $query)->count(),
                    'recent' => (clone $query)->where('created_at', '>=', $since)->count(),
                ];
                $max = (clone $query)->max('created_at');
                if ($max && (! $last || Carbon::parse($max)->gt($last))) {
                    $last = Carbon::parse($max);
                }
            }
            $rows[] = [
                'key' => $module,
                'enabled' => $school->moduleEnabled($module),
                'core' => ModuleCatalogue::isCore($module),
                'figures' => $figures,
                'last' => $last,
                'used' => collect($figures)->sum('total') > 0,
            ];
        }

        return $rows;
    }

    private function finance(School $school, $yearId): array
    {
        $invoices = DB::table('student_invoices')->where('school_id', $school->id)->where('status', '!=', 'cancelled')
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId));
        $billed = (float) (clone $invoices)->sum('total');
        $collected = (float) (clone $invoices)->sum('paid');

        return [
            'billed' => $billed,
            'collected' => $collected,
            'rate' => $billed > 0 ? round($collected * 100 / $billed, 1) : 0,
            'debtors' => (clone $invoices)->whereIn('status', ['unpaid', 'partial'])->count(),
            'recent' => (float) DB::table('payments')->where('school_id', $school->id)->where('status', 'valid')
                ->where('created_at', '>=', now()->subDays(self::WINDOW))->sum('amount'),
        ];
    }

    /** @return array<string,int> role name => accounts */
    private function roleCounts($users): array
    {
        $counts = [];
        foreach ($users as $user) {
            foreach ($user->roles as $role) {
                $name = __($role->name);
                $counts[$name] = ($counts[$name] ?? 0) + 1;
            }
        }
        arsort($counts);

        return $counts;
    }

    /** Recorded operations per day over the last two weeks. @return array<string,int> Y-m-d => count */
    private function timeline(School $school): array
    {
        $from = today()->subDays(13);
        $counts = AuditLog::where('school_id', $school->id)->where('created_at', '>=', $from)
            ->selectRaw('cast(created_at as date) as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
        $days = [];
        for ($d = $from->copy(); $d->lte(today()); $d->addDay()) {
            $days[$d->toDateString()] = (int) ($counts[$d->toDateString()] ?? 0);
        }

        return $days;
    }

    /** @return list<array{tone:string,message:string}> */
    private function alerts(School $school, $year, $promoters, ?Carbon $lastActivity): array
    {
        $alerts = [];
        if (! $school->is_active) {
            $alerts[] = ['tone' => 'warning', 'message' => __('The school is deactivated: nobody in it can log in.')];
        }
        if ($promoters->isEmpty()) {
            $alerts[] = ['tone' => 'danger', 'message' => __('The school has no promoter.')];
        } elseif ($promoters->every(fn ($p) => ! $p->last_login_at)) {
            $alerts[] = ['tone' => 'warning', 'message' => __('The promoter has never logged in.')];
        } elseif ($promoters->every(fn ($p) => ! $p->is_active)) {
            $alerts[] = ['tone' => 'danger', 'message' => __('Every promoter account of the school is disabled.')];
        }
        if (! $year) {
            $alerts[] = ['tone' => 'warning', 'message' => __('No academic year is open.')];
        }
        if (! $lastActivity) {
            $alerts[] = ['tone' => 'info', 'message' => __('No activity recorded yet.')];
        } elseif ($lastActivity->lt(now()->subDays(self::DORMANT_AFTER))) {
            $alerts[] = ['tone' => 'warning', 'message' => __('No activity for :days days.', ['days' => (int) $lastActivity->diffInDays(now())])];
        }
        $failed = DB::table('notification_deliveries')->where('school_id', $school->id)->where('status', 'failed')->count();
        if ($failed) {
            $alerts[] = ['tone' => 'danger', 'message' => trans_choice(':count message could not be sent.|:count messages could not be sent.', $failed)];
        }

        return $alerts;
    }

    /** What an audit entry means, in words: "Logged in", "Exam session: allocated"… */
    public static function actionLabel(string $action): string
    {
        $known = [
            'auth.login' => 'Logged in', 'auth.login_matricule' => 'Logged in with the registration number',
            'auth.first_password_set' => 'Chose his own password', 'document.uploaded' => 'Document uploaded',
            'document.deleted' => 'Document deleted', 'exam.allocated' => 'Exam rooms allocated',
            'exam.allocation_synced' => 'Exam room plan updated', 'exam.attendance_recorded' => 'Exam attendance recorded',
            'exam.class_rooms' => 'Exam rooms of a class assigned', 'exam.rooms_suggested' => 'Exam rooms chosen automatically',
            'grades.corrected' => 'Mark corrected', 'payment.recorded' => 'Payment recorded', 'payment.cancelled' => 'Payment cancelled',
            'report_card.superseded' => 'Report card replaced', 'report_cards.generated' => 'Report cards generated',
            'role.created' => 'Role created', 'role.permissions_updated' => 'Permissions of a role changed',
            'school.created' => 'School created', 'school.modules_updated' => 'Modules changed', 'school.settings_updated' => 'Settings changed',
            'student.access_slips_printed' => 'Student access slips printed', 'student.account_created' => 'Student account created',
            'student.account_reset' => 'Student password reset', 'student.class_changed' => 'Student changed class',
            'student.decision' => 'End-of-year decision', 'student.updated' => 'Student record updated',
            'teaching_unit.created' => 'Teaching unit created', 'user.created' => 'User account created', 'user.updated' => 'User account updated',
            'workflow.saved' => 'Validation workflow saved', 'platform.password_reset' => 'Password reset by the platform',
            'platform.promoter_created' => 'Promoter created', 'platform.super_admin_created' => 'Super administrator created',
            'school.activated' => 'School activated', 'school.deactivated' => 'School deactivated',
        ];
        if (isset($known[$action])) {
            return __($known[$action]);
        }
        // Lifecycle transitions are recorded as "<subject>.<new state>".
        [$subject, $state] = array_pad(explode('.', $action, 2), 2, '');
        $status = __('enums.status.'.$state);

        return self::subjectLabel($subject).' : '.($status === 'enums.status.'.$state ? str_replace('_', ' ', $state) : mb_strtolower($status));
    }

    public static function subjectLabel(?string $type): string
    {
        $labels = [
            'user' => 'User account', 'student' => 'Student', 'staff' => 'Staff member', 'school' => 'School', 'school_class' => 'Class',
            'enrollment' => 'Enrollment', 'assessment' => 'Assessment', 'assessment_workflow' => 'Validation workflow',
            'exam_session' => 'Exam session', 'report_card' => 'Report card', 'payment' => 'Payment', 'invoice' => 'Invoice',
            'announcement' => 'Announcement', 'academic_year' => 'Academic year', 'academic_period' => 'Academic period',
            'teaching_unit' => 'Teaching unit', 'generated_document' => 'Document', 'notification_delivery' => 'Message', 'role' => 'Role',
        ];

        return isset($labels[$type]) ? __($labels[$type]) : ucfirst(str_replace('_', ' ', (string) $type));
    }
}
