<?php

namespace App\Providers;

use App\Domain\Identity\Models\User;
use App\Domain\Localization\Contracts\MachineTranslator;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Student;
use App\Infrastructure\Translation\LibreTranslateTranslator;
use App\Infrastructure\Translation\NullTranslator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);

        $this->app->bind(MachineTranslator::class, function () {
            return config('siges.translation.driver') === 'libretranslate'
                ? new LibreTranslateTranslator(config('siges.translation.libretranslate_url'), config('siges.translation.libretranslate_key'))
                : new NullTranslator;
        });

        $this->app->bind(\App\Domain\Notification\Contracts\SmsGateway::class, function () {
            $c = config('siges.sms');

            return match ($c['driver']) {
                'twilio' => new \App\Infrastructure\Notification\Sms\TwilioSmsGateway((string) $c['twilio_sid'], (string) $c['twilio_token'], (string) $c['twilio_from']),
                'http' => new \App\Infrastructure\Notification\Sms\HttpSmsGateway((string) $c['http_url'], $c['http_token'], (string) $c['sender']),
                default => new \App\Infrastructure\Notification\Sms\LogSmsGateway,
            };
        });

        $this->app->singleton(\App\Infrastructure\Database\RowLevelSecurity::class);
    }

    public function boot(): void
    {
        // PostgreSQL row-level security follows the selected school; policies are
        // (re)installed after every migration, which runs as the table owner.
        TenantContext::forgetListeners();
        TenantContext::listen(fn (?int $schoolId) => $this->app->make(\App\Infrastructure\Database\RowLevelSecurity::class)->apply($schoolId));
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsStarted::class, function () {
            if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql') {
                \Illuminate\Support\Facades\DB::unprepared('RESET ROLE');
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsEnded::class,
            fn () => $this->app->make(\App\Infrastructure\Database\RowLevelSecurity::class)->install());

        // Model ids in URLs are numeric: anything else is a 404, not a database error.
        foreach (['academic_year', 'allocation', 'announcement', 'assessment', 'assignment', 'availability', 'classSubject', 'class',
            'document', 'enrollment', 'entry', 'event', 'exam', 'invoice', 'payment', 'period', 'reportCard', 'room', 'school',
            'staff', 'student', 'structure', 'translation', 'workflow', 'user', 'role', 'subject', 'level', 'category', 'classroom', 'fee', 'feeType'] as $parameter) {
            \Illuminate\Support\Facades\Route::pattern($parameter, '[0-9]+');
        }

        Model::preventLazyLoading(false);
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'user' => User::class,
            'student' => Student::class,
            'staff' => StaffMember::class,
            'school' => \App\Domain\School\Models\School::class,
            'school_class' => \App\Domain\Academic\Models\SchoolClass::class,
            'enrollment' => \App\Domain\Student\Models\Enrollment::class,
            'assessment' => \App\Domain\Assessment\Models\Assessment::class,
            'assessment_workflow' => \App\Domain\Assessment\Models\AssessmentWorkflow::class,
            'exam_session' => \App\Domain\Examination\Models\ExamSession::class,
            'report_card' => \App\Domain\Report\Models\ReportCard::class,
            'payment' => \App\Domain\Finance\Models\Payment::class,
            'invoice' => \App\Domain\Finance\Models\Invoice::class,
            'announcement' => \App\Domain\Localization\Models\Announcement::class,
            'academic_year' => \App\Domain\Academic\Models\AcademicYear::class,
            'academic_period' => \App\Domain\Academic\Models\AcademicPeriod::class,
            'teaching_unit' => \App\Domain\Academic\Models\TeachingUnit::class,
            'generated_document' => \App\Domain\Document\Models\GeneratedDocument::class,
            'notification_delivery' => \App\Domain\Notification\Models\NotificationDelivery::class,
            'role' => \App\Domain\Identity\Models\Role::class,
        ]);

        // Every permission key is a Gate ability: @can('students.create'), ->middleware('can:grades.validate').
        // A permission whose module is disabled for the current school is refused to everyone.
        // The Super Administrator runs the platform only: he holds no permission inside a school
        // (his pages are guarded by the "super" middleware). The promoter holds every school permission.
        Gate::before(function (User $user, string $ability) {
            if (! $user->moduleAllows($ability)) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return false;
            }

            return $user->hasPermission($ability) ?: null;
        });

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');
    }
}
