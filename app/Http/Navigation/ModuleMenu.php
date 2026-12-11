<?php

namespace App\Http\Navigation;

use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;

/**
 * Single source of truth for the application's modules: the sidebar and the
 * dashboard launcher are both built from it, filtered by the user's permissions
 * and by the modules switched on for the current school.
 */
class ModuleMenu
{
    /**
     * @return list<array{key:string,label:string,icon:string,items:list<array{route:string,label:string,icon:string,match:string,hint:string}>}>
     */
    public static function for(?User $user, ?School $school): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        if ($user->isSuperAdmin()) {
            // The super administrator runs the platform only: no school page.
            $groups[] = self::group('platform', 'Platform', 'building', [
                self::item('admin.schools.index', 'Schools', 'building', 'Create, open and manage schools', 'admin.schools'),
                self::item('admin.promoters.index', 'Promoters', 'briefcase', 'Who runs each school', 'admin.promoters'),
                self::item('admin.users.index', 'Platform accounts', 'users', 'Super administrators and promoters', 'admin.users'),
                self::item('admin.audit', 'Platform audit trail', 'eye', 'Every change, every school', 'admin.audit'),
                self::item('admin.deliveries', 'E-mails & SMS', 'mail', 'Messages sent by every school', 'admin.deliveries'),
            ]);

            return $groups;
        }

        if (! $school) {
            return $groups;
        }

        // Student / parent space: one page per subject, like the rest of the application.
        // Only for accounts linked to a student or a guardian (the promoter holds every permission).
        $portal = $user->can('portal.view') && ($user->student || $user->guardian);
        $groups[] = self::group('portal', 'My school year', 'student', $portal ? array_filter([
            self::item('portal.index', 'My space', 'user', 'Overview of the school year', 'portal.index'),
            $user->can('exams.view_own') ? self::item('portal.exams', 'My exams', 'calendar', 'Rooms and seats of every paper', 'portal.exams') : null,
            $school->moduleEnabled('timetable') ? self::item('portal.timetable', 'Timetable', 'clock', 'Lessons of the week', 'portal.timetable') : null,
            $school->moduleEnabled('report_cards') ? self::item('portal.report-cards', 'Report cards', 'award', 'Averages, ranks and PDF', 'portal.report-card') : null,
            $school->moduleEnabled('finance') ? self::item('portal.fees', 'Fees', 'wallet', 'Invoices and balance', 'portal.fees') : null,
        ]) : []);

        $groups[] = self::group('general', 'General', 'home', array_filter([
            $school->moduleEnabled('services') ? self::item('announcements.index', 'Announcements', 'megaphone', 'News for the school community') : null,
            self::item('generated-documents.index', 'My documents', 'file', 'Exports and generated PDFs'),
        ]));

        $groups[] = self::group('academic', 'Academic structure', 'layers', $user->can('academic.manage') ? array_filter([
            self::item('academic-years.index', 'Academic years', 'calendar', 'Years, terms and periods'),
            self::item('levels.index', 'Levels', 'layers', 'Primary, middle, high school…'),
            self::item('classes.index', 'Classes', 'grid', 'Classes, capacity and main teacher'),
            self::item('subjects.index', 'Subjects', 'book', 'Subjects and coefficients'),
            $school->setting('credit_system') ? self::item('teaching-units.index', 'Teaching units & credits', 'award', 'Units and credits') : null,
        ]) : []);

        $groups[] = self::group('people', 'People', 'users', array_filter([
            $user->can('students.view') ? self::item('students.index', 'Students', 'student', 'Registration, files and enrolments') : null,
            $user->can('students.promote') ? self::item('promotions.index', 'Promotions', 'trending', 'End-of-year decisions') : null,
            $user->can('staff.view') ? self::item('staff.index', 'Staff', 'briefcase', 'Teachers and personnel') : null,
            $user->can('staff.manage') ? self::item('assignments.index', 'Teacher assignments', 'link', 'Who teaches what') : null,
        ]));

        $groups[] = self::group('planning', 'Planning', 'clock', array_filter([
            $user->can('timetable.view') ? self::item('timetable.index', 'Timetables', 'clock', 'Weekly schedules') : null,
            $user->can('timetable.manage') ? self::item('classrooms.index', 'Rooms', 'door', 'Classrooms and capacity') : null,
            $user->can('attendance.view') ? self::item('attendance.index', 'Attendance', 'check', 'Roll calls and absences')
                : ($user->can('attendance.take') ? self::item('attendance.create', 'Take attendance', 'check', 'Call the roll', 'attendance') : null),
        ]));

        $groups[] = self::group('evaluation', 'Evaluation', 'clipboard', array_filter([
            $user->can('assessments.configure') ? self::item('assessment-categories.index', 'Evaluation categories', 'tag', 'Tests, exams and weights') : null,
            $user->can('assessments.configure') ? self::item('workflows.index', 'Average calculation', 'flow', 'Weight of each kind of mark') : null,
            $user->can('grades.view') ? self::item('assessments.index', 'Assessments & marks', 'edit', 'Mark entry and validation') : null,
            $user->can('grades.view') ? self::item('results.index', 'Results & rankings', 'chart', 'Averages and ranks') : null,
            $user->can('exams.documents') ? self::item('exams.index', 'Examinations', 'clipboard', 'Sessions, rooms and seating') : null,
            $user->can('reportcards.view') ? self::item('report-cards.index', 'Report cards', 'award', 'Generation and publication') : null,
        ]));

        $groups[] = self::group('finance', 'Finance', 'wallet', array_filter([
            $user->can('finance.configure') ? self::item('fees.index', 'School fees', 'tag', 'Fee schedules per class') : null,
            $user->can('finance.view') ? self::item('invoices.index', 'Invoices & payments', 'wallet', 'Billing and receipts') : null,
            $user->can('finance.reports') ? self::item('finance.reports', 'Financial reports', 'chart', 'Collections and debtors', 'finance') : null,
        ]));

        $groups[] = self::group('admin', 'Administration', 'settings', array_filter([
            $user->can('settings.manage') ? self::item('settings', 'School settings', 'settings', 'Identity, formats and rules') : null,
            $user->can('users.manage') ? self::item('users.index', 'Users', 'user', 'Accounts and access') : null,
            $user->can('roles.manage') ? self::item('roles.index', 'Roles & permissions', 'shield', 'Who can do what') : null,
            $user->can('settings.manage') ? self::item('deliveries.index', 'E-mails & SMS', 'mail', 'Outgoing messages') : null,
            $user->can('audit.view') ? self::item('audit', 'Audit trail', 'eye', 'History of every change') : null,
        ]));

        return array_values(array_filter($groups, fn ($g) => $g['items'] !== []));
    }

    private static function group(string $key, string $label, string $icon, array $items): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'items' => array_values($items)];
    }

    private static function item(string $route, string $label, string $icon, string $hint, ?string $match = null): array
    {
        return ['route' => $route, 'label' => $label, 'icon' => $icon, 'hint' => $hint, 'match' => $match ?? explode('.', $route)[0]];
    }
}
