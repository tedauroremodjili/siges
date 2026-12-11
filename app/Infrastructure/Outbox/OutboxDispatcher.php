<?php

namespace App\Infrastructure\Outbox;

use App\Application\Notification\NotificationService;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\Shared\Models\OutboxMessage;
use App\Domain\Student\Models\Student;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Publishes pending outbox messages: in-app notifications plus e-mail / SMS
 * deliveries (see NotificationService).
 */
class OutboxDispatcher
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function dispatchPending(int $limit = 100): int
    {
        $done = 0;
        $messages = OutboxMessage::whereNull('processed_at')->where('attempts', '<', 5)->orderBy('id')->limit($limit)->get();

        foreach ($messages as $message) {
            try {
                $this->handle($message);
                $message->update(['processed_at' => now(), 'attempts' => $message->attempts + 1, 'last_error' => null]);
                $done++;
            } catch (Throwable $e) {
                $message->update(['attempts' => $message->attempts + 1, 'last_error' => mb_substr($e->getMessage(), 0, 1000)]);
                Log::warning('Outbox message failed', ['id' => $message->id, 'error' => $e->getMessage()]);
            }
        }

        return $done;
    }

    private function handle(OutboxMessage $message): void
    {
        $p = $message->payload;
        $school = School::find($message->school_id);
        if (! $school) {
            return;
        }

        match ($message->event) {
            'report_card.published' => $this->toStudentFamily($school, $message->event, (int) $p['student_id'],
                'enums.notifications.report_card_published', ['period' => $p['period'] ?? ''], '/portal'),
            'payment.recorded' => $this->toStudentFamily($school, $message->event, (int) $p['student_id'],
                'enums.notifications.payment_recorded', ['amount' => $p['amount'], 'receipt' => $p['receipt']], '/portal'),
            'assessment.validated' => $this->toUser($school, $message->event, $p['teacher_user_id'] ?? null,
                'enums.notifications.assessment_validated', ['title' => $p['title']], '/assessments/'.$p['assessment_id']),
            'student.enrolled' => $this->toSchoolAdmins($school, $message->event,
                'enums.notifications.student_enrolled', ['name' => $p['name'], 'class' => $p['class']], '/students/'.$p['student_id']),
            'document.ready' => $this->toUser($school, $message->event, $p['user_id'] ?? null,
                'enums.notifications.document_ready', ['title' => $p['title']], '/documents/generated'),
            'document.failed' => $this->toUser($school, $message->event, $p['user_id'] ?? null,
                'enums.notifications.document_failed', ['title' => $p['title']], '/documents/generated'),
            default => null,
        };
    }

    /** The student's account, the guardians' accounts and, by e-mail/SMS, guardians without an account. */
    private function toStudentFamily(School $school, string $event, int $studentId, string $key, array $params, string $url): void
    {
        $student = Student::withoutGlobalScopes()->with('guardians')->where('school_id', $school->id)->find($studentId);
        if (! $student) {
            return;
        }
        $userIds = $student->guardians->pluck('user_id')->push($student->user_id)->filter()->unique();
        $this->notifications->notify($school, $event, User::whereIn('id', $userIds)->get(),
            $student->guardians->whereNull('user_id')->values(), $key, $params, $url);
    }

    private function toUser(School $school, string $event, ?int $userId, string $key, array $params, string $url): void
    {
        if ($userId && ($user = User::find($userId))) {
            $this->notifications->notify($school, $event, collect([$user]), collect(), $key, $params, $url);
        }
    }

    private function toSchoolAdmins(School $school, string $event, string $key, array $params, string $url): void
    {
        $admins = User::where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->withoutGlobalScopes()->where('key', 'promoter'))->get();
        // Internal information: in-app only (an import would otherwise send hundreds of e-mails).
        $this->notifications->notify($school, $event, $admins, collect(), $key, $params, $url, external: false);
    }
}
