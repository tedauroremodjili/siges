<?php

use App\Http\Controllers\Academic\AcademicYearController;
use App\Http\Controllers\Academic\ClassController;
use App\Http\Controllers\Academic\LevelController;
use App\Http\Controllers\Academic\SubjectController;
use App\Http\Controllers\Admin\SchoolAdminController;
use App\Http\Controllers\Assessment\AssessmentController;
use App\Http\Controllers\Assessment\CategoryController;
use App\Http\Controllers\Assessment\ResultsController;
use App\Http\Controllers\Assessment\WorkflowController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Exam\ExamController;
use App\Http\Controllers\Finance\FeeController;
use App\Http\Controllers\Finance\FinanceReportController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Report\ReportCardController;
use App\Http\Controllers\School\AnnouncementController;
use App\Http\Controllers\School\AuditController;
use App\Http\Controllers\School\DocumentController;
use App\Http\Controllers\School\NotificationController;
use App\Http\Controllers\School\RoleController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\UserController;
use App\Http\Controllers\Staff\AssignmentController;
use App\Http\Controllers\Staff\StaffController;
use App\Http\Controllers\Student\PromotionController;
use App\Http\Controllers\Student\StudentController;
use App\Http\Controllers\Student\StudentImportController;
use App\Http\Controllers\Timetable\ClassroomController;
use App\Http\Controllers\Timetable\TimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::post('/locale/{locale}', [ProfileController::class, 'locale'])->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/login/student', [AuthController::class, 'loginStudent'])->name('login.student');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    // First sign-in with a temporary password (student access slip).
    Route::get('/password/first', [\App\Http\Controllers\FirstPasswordController::class, 'edit'])->name('password.first');
    Route::post('/password/first', [\App\Http\Controllers\FirstPasswordController::class, 'update'])->name('password.first.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');

    // ---------------- Platform administration (Super Administrator) ----------------
    Route::middleware('super')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/schools', [SchoolAdminController::class, 'index'])->name('schools.index');
        Route::get('/schools/create', [SchoolAdminController::class, 'create'])->name('schools.create');
        Route::post('/schools', [SchoolAdminController::class, 'store'])->name('schools.store');
        Route::get('/schools/{school}', [SchoolAdminController::class, 'show'])->name('schools.show')->whereNumber('school');
        Route::get('/schools/{school}/edit', [SchoolAdminController::class, 'edit'])->name('schools.edit');
        Route::put('/schools/{school}', [SchoolAdminController::class, 'update'])->name('schools.update');
        Route::post('/schools/{school}/toggle', [SchoolAdminController::class, 'toggle'])->name('schools.toggle');
        Route::post('/schools/{school}/admins', [SchoolAdminController::class, 'addAdmin'])->name('schools.admins');
        Route::get('/users', [\App\Http\Controllers\Admin\PlatformController::class, 'users'])->name('users.index');
        Route::get('/promoters', [\App\Http\Controllers\Admin\PlatformController::class, 'promoters'])->name('promoters.index');
        Route::post('/users', [\App\Http\Controllers\Admin\PlatformController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/toggle', [\App\Http\Controllers\Admin\PlatformController::class, 'toggleUser'])->name('users.toggle');
        Route::post('/users/{user}/password', [\App\Http\Controllers\Admin\PlatformController::class, 'resetPassword'])->name('users.password');
        Route::get('/audit', [\App\Http\Controllers\Admin\PlatformController::class, 'audit'])->name('audit');
        Route::get('/deliveries', [\App\Http\Controllers\Admin\PlatformController::class, 'deliveries'])->name('deliveries');
    });

    // ---------------- Student / Parent portal ----------------
    Route::middleware(['tenant', 'can:portal.view'])->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::get('/exams', [PortalController::class, 'exams'])->name('exams');
        Route::get('/timetable', [PortalController::class, 'timetable'])->name('timetable');
        Route::get('/report-cards', [PortalController::class, 'reportCards'])->name('report-cards');
        Route::get('/fees', [PortalController::class, 'fees'])->name('fees');
        Route::get('/report-cards/{reportCard}/pdf', [PortalController::class, 'reportCardPdf'])->name('report-card');
        Route::get('/students/{student}/exams.pdf', [PortalController::class, 'examsPdf'])->name('exams.pdf');
    });

    // ---------------- School space ----------------
    Route::middleware('tenant')->group(function () {
        Route::get('/announcements', [AnnouncementController::class, 'index'])->middleware('module:services')->name('announcements.index');
        Route::post('/lifecycle/{type}/{id}', \App\Http\Controllers\Shared\LifecycleController::class)->whereNumber('id')->name('lifecycle.transition');

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
            Route::put('/settings', [SettingsController::class, 'update']);
            Route::get('/deliveries', [\App\Http\Controllers\School\DeliveryController::class, 'index'])->name('deliveries.index');
        });
        // Documents generated in the background (each user sees their own)
        Route::get('/documents/generated', [\App\Http\Controllers\School\GeneratedDocumentController::class, 'index'])->name('generated-documents.index');
        Route::get('/documents/generated/{generatedDocument}', [\App\Http\Controllers\School\GeneratedDocumentController::class, 'download'])->whereNumber('generatedDocument')->name('generated-documents.download');
        Route::post('/documents/generated/{generatedDocument}/retry', [\App\Http\Controllers\School\GeneratedDocumentController::class, 'retry'])->whereNumber('generatedDocument')->name('generated-documents.retry');
        Route::delete('/documents/generated/{generatedDocument}', [\App\Http\Controllers\School\GeneratedDocumentController::class, 'destroy'])->whereNumber('generatedDocument')->name('generated-documents.destroy');
        Route::middleware('can:users.manage')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
        });
        Route::middleware('can:roles.manage')->group(function () {
            Route::resource('roles', RoleController::class)->except(['show']);
        });
        Route::get('/audit', [AuditController::class, 'index'])->middleware('can:audit.view')->name('audit');

        // Academic structure
        Route::middleware('can:academic.manage')->group(function () {
            Route::resource('academic-years', AcademicYearController::class)->except(['create', 'edit', 'destroy']);
            Route::post('/academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
            Route::post('/academic-years/{academic_year}/close', [AcademicYearController::class, 'close'])->name('academic-years.close');
            Route::post('/academic-years/{academic_year}/periods', [AcademicYearController::class, 'storePeriod'])->name('periods.store');
            Route::delete('/periods/{period}', [AcademicYearController::class, 'destroyPeriod'])->name('periods.destroy');
            Route::post('/periods/{period}/toggle', [AcademicYearController::class, 'togglePeriod'])->name('periods.toggle');
            Route::post('/academic-years/{academic_year}/events', [AcademicYearController::class, 'storeEvent'])->name('events.store');
            Route::delete('/events/{event}', [AcademicYearController::class, 'destroyEvent'])->name('events.destroy');

            Route::resource('levels', LevelController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('/teaching-units/assign', [\App\Http\Controllers\Academic\TeachingUnitController::class, 'assign'])->name('teaching-units.assign');
            Route::resource('teaching-units', \App\Http\Controllers\Academic\TeachingUnitController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('classes', ClassController::class)->except(['show']);
            Route::post('/classes/{class}/subjects', [ClassController::class, 'addSubject'])->name('classes.subjects.store');
            Route::put('/class-subjects/{classSubject}', [ClassController::class, 'updateSubject'])->name('classes.subjects.update');
            Route::delete('/class-subjects/{classSubject}', [ClassController::class, 'removeSubject'])->name('classes.subjects.destroy');
            Route::resource('subjects', SubjectController::class)->except(['show']);
        });
        Route::get('/classes/{class}', [ClassController::class, 'show'])->middleware('can:students.view')->name('classes.show');

        // Students
        Route::middleware('can:students.import')->group(function () {
            Route::get('/students/import', [StudentImportController::class, 'create'])->name('students.import');
            Route::post('/students/import', [StudentImportController::class, 'analyse'])->name('students.import.analyse');
            Route::post('/students/import/confirm', [StudentImportController::class, 'confirm'])->name('students.import.confirm');
            Route::get('/students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
        });
        Route::get('/students/export', [StudentController::class, 'export'])->middleware('can:students.view')->name('students.export');
        Route::get('/students', [StudentController::class, 'index'])->middleware('can:students.view')->name('students.index');
        Route::get('/students/create', [StudentController::class, 'create'])->middleware('can:students.create')->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->middleware('can:students.create')->name('students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->middleware('can:students.view')->name('students.show');
        Route::middleware('can:students.edit')->group(function () {
            Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::post('/students/{student}/enroll', [StudentController::class, 'enroll'])->name('students.enroll');
            Route::post('/enrollments/{enrollment}/class', [StudentController::class, 'changeClass'])->name('enrollments.class');
            Route::post('/students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
            Route::post('/students/{student}/guardians', [StudentController::class, 'addGuardian'])->name('students.guardians');
            Route::post('/students/{student}/notes', [StudentController::class, 'addNote'])->name('students.notes');
            Route::post('/students/{student}/account', [StudentController::class, 'createAccount'])->name('students.account');
            Route::post('/students/{student}/account/reset', [StudentController::class, 'resetAccount'])->name('students.account.reset');
            Route::post('/classes/{class}/access-slips', \App\Http\Controllers\Student\AccessSlipController::class)->name('classes.access-slips');
        });
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->middleware('can:students.delete')->name('students.destroy');
        Route::middleware('can:students.promote')->group(function () {
            Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
            Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        });

        // Staff
        Route::get('/staff', [StaffController::class, 'index'])->middleware('can:staff.view')->name('staff.index');
        Route::middleware('can:staff.manage')->group(function () {
            Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
            Route::post('/staff/{staff}/deactivate', [StaffController::class, 'deactivate'])->name('staff.deactivate');
            Route::post('/staff/{staff}/reactivate', [StaffController::class, 'reactivate'])->name('staff.reactivate');
            Route::post('/staff/{staff}/availabilities', [StaffController::class, 'addAvailability'])->name('staff.availabilities');
            Route::delete('/availabilities/{availability}', [StaffController::class, 'removeAvailability'])->name('availabilities.destroy');
            Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
            Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
            Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        });
        Route::get('/staff/{staff}', [StaffController::class, 'show'])->middleware('can:staff.view')->name('staff.show');

        // Timetable
        Route::middleware('can:timetable.manage')->group(function () {
            Route::resource('classrooms', ClassroomController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('/timetable', [TimetableController::class, 'store'])->name('timetable.store');
            Route::delete('/timetable/{entry}', [TimetableController::class, 'destroy'])->name('timetable.destroy');
        });
        Route::middleware('can:timetable.view')->group(function () {
            Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
            Route::get('/timetable/pdf', [TimetableController::class, 'pdf'])->name('timetable.pdf');
        });

        // Pedagogical engine
        Route::middleware('can:assessments.configure')->group(function () {
            Route::resource('assessment-categories', CategoryController::class)->only(['index', 'store', 'update']);
            Route::resource('workflows', WorkflowController::class)->except(['destroy']);
            Route::post('/workflows/{workflow}/deactivate', [WorkflowController::class, 'deactivate'])->name('workflows.deactivate');
        });
        Route::middleware('can:grades.view')->group(function () {
            Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
            Route::get('/results', [ResultsController::class, 'index'])->name('results.index');
            Route::get('/results/export', [ResultsController::class, 'export'])->name('results.export');
        });
        Route::middleware('can:assessments.manage')->group(function () {
            Route::get('/assessments/create', [AssessmentController::class, 'create'])->name('assessments.create');
            Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
            Route::get('/assessments/{assessment}/edit', [AssessmentController::class, 'edit'])->name('assessments.edit');
            Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
            Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy'])->name('assessments.destroy');
        });
        Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->middleware('can:grades.view')->name('assessments.show');
        Route::post('/assessments/{assessment}/grades', [AssessmentController::class, 'saveGrades'])->middleware('can:grades.enter')->name('assessments.grades');
        Route::post('/assessments/{assessment}/status', [AssessmentController::class, 'transition'])->name('assessments.transition');

        // Examinations
        Route::middleware('can:exams.manage')->group(function () {
            Route::get('/exams/create', [ExamController::class, 'create'])->name('exams.create');
            Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
            Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
            Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
            Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
            Route::post('/exams/{exam}/rooms', [ExamController::class, 'addRoom'])->name('exams.rooms.store');
            Route::put('/exam-rooms/{room}', [ExamController::class, 'updateRoom'])->name('exams.rooms.update');
            Route::delete('/exam-rooms/{room}', [ExamController::class, 'removeRoom'])->name('exams.rooms.destroy');
            Route::post('/exams/{exam}/allocate', [ExamController::class, 'allocate'])->name('exams.allocate');
            Route::post('/exams/{exam}/classes', [ExamController::class, 'assignClass'])->name('exams.classes.assign');
            Route::post('/exam-allocations/{allocation}/move', [ExamController::class, 'move'])->name('exams.move');
            Route::post('/exam-allocations/{allocation}/swap', [ExamController::class, 'swap'])->name('exams.swap');
            Route::post('/exams/{exam}/rooms/suggest', [ExamController::class, 'suggestRooms'])->name('exams.rooms.suggest');
            Route::post('/exams/{exam}/validate', [ExamController::class, 'validateSession'])->name('exams.validate');
        });
        Route::middleware('can:exams.supervise')->group(function () {
            Route::get('/exam-rooms/{room}', [ExamController::class, 'room'])->name('exams.room');
            Route::post('/exam-rooms/{room}/attendance', [ExamController::class, 'attendance'])->name('exams.attendance');
        });
        Route::middleware('can:exams.documents')->group(function () {
            Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
            Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
            Route::post('/exams/{exam}/pdf/{sheet}', [ExamController::class, 'pdf'])->name('exams.pdf');
            Route::get('/exam-rooms/{room}/pdf/{sheet}', [ExamController::class, 'roomPdf'])->name('exams.room.pdf');
        });

        // Daily attendance
        Route::middleware('can:attendance.view')->group(function () {
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
        });
        Route::middleware('can:attendance.take')->group(function () {
            Route::get('/attendance/take', [AttendanceController::class, 'create'])->name('attendance.create');
            Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        });

        // Report cards
        Route::middleware('can:reportcards.view')->group(function () {
            Route::get('/report-cards', [ReportCardController::class, 'index'])->name('report-cards.index');
            Route::post('/report-cards/class-pdf', [ReportCardController::class, 'classPdf'])->name('report-cards.class-pdf');
            Route::get('/report-cards/{reportCard}', [ReportCardController::class, 'show'])->name('report-cards.show');
            Route::get('/report-cards/{reportCard}/pdf', [ReportCardController::class, 'pdf'])->name('report-cards.pdf');
        });
        Route::post('/report-cards/generate', [ReportCardController::class, 'generate'])->middleware('can:reportcards.generate')->name('report-cards.generate');
        Route::post('/report-cards/bulk', [ReportCardController::class, 'bulk'])->name('report-cards.bulk');
        Route::post('/report-cards/{reportCard}/status', [ReportCardController::class, 'transition'])->name('report-cards.transition');
        Route::put('/report-cards/{reportCard}', [ReportCardController::class, 'update'])->middleware('can:reportcards.generate')->name('report-cards.update');

        // Finance
        Route::middleware('can:finance.configure')->group(function () {
            Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
            Route::post('/fee-types', [FeeController::class, 'storeType'])->name('fees.types.store');
            Route::post('/fee-structures', [FeeController::class, 'storeStructure'])->name('fees.structures.store');
            Route::delete('/fee-structures/{structure}', [FeeController::class, 'destroyStructure'])->name('fees.structures.destroy');
            Route::post('/invoices/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        });
        Route::middleware('can:finance.view')->group(function () {
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/payments/{payment}/receipt', [InvoiceController::class, 'receipt'])->name('payments.receipt');
        });
        Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'pay'])->middleware('can:payments.manage')->name('invoices.pay');
        Route::post('/payments/{payment}/cancel', [InvoiceController::class, 'cancel'])->middleware('can:payments.cancel')->name('payments.cancel');
        Route::middleware('can:finance.reports')->group(function () {
            Route::get('/finance/reports', [FinanceReportController::class, 'index'])->name('finance.reports');
            Route::get('/finance/reports/export', [FinanceReportController::class, 'export'])->name('finance.export');
        });

        // Documents, announcements & translations
        Route::middleware('can:documents.manage')->group(function () {
            Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
            Route::get('/documents/{document}', [DocumentController::class, 'download'])->name('documents.download');
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
        });
        Route::middleware('can:announcements.manage')->group(function () {
            Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });
        Route::middleware('can:translations.manage')->group(function () {
            Route::post('/announcements/{announcement}/translate', [AnnouncementController::class, 'translate'])->name('announcements.translate');
            Route::post('/translations/{translation}/validate', [AnnouncementController::class, 'validateTranslation'])->name('translations.validate');
        });
    });
});
