<?php

namespace App\Domain\Shared\Lifecycle;

/**
 * Plain-language description of each lifecycle, for the "Steps" card of detail pages:
 * the usual order of the steps, what each status means, and what each action does.
 * The rules themselves stay in each model's LIFECYCLE constant; this only explains them.
 *
 * Per morph type:
 *   'path'    => main steps in order (null: statuses with no natural order, e.g. a person's situation)
 *   'states'  => status => meaning
 *   'actions' => target status (or 'from>to') => [button label, consequence]
 *   'auto'    => optional sentence when the status changes by itself
 */
class WorkflowGuide
{
    private const GUIDES = [
        'academic_year' => [
            'path' => ['planned', 'active', 'closed', 'archived'],
            'states' => [
                'planned' => 'Being prepared: set up its periods, classes and fees. It is not the working year yet.',
                'active' => 'The working year of the school: enrolments, marks, exams and payments are recorded in it.',
                'closed' => 'The year is over: its periods are closed and the enrolments are completed.',
                'archived' => 'Kept for history only.',
            ],
            'actions' => [
                'active' => ['Make it the working year', 'It becomes the year used everywhere in the school. The year that was active goes back to "planned".'],
                'active>planned' => ['Put back in preparation', 'The year stops being the working year.'],
                'closed' => ['Close the year', 'Every open period is closed and every enrolment is marked as completed. Report cards still in validation must be published first.'],
                'archived' => ['Archive the year', 'The year is kept for history only.'],
            ],
        ],
        'exam_session' => [
            'path' => ['draft', 'allocated', 'validated', 'completed', 'archived'],
            'states' => [
                'draft' => 'Created: the classes and rooms are chosen, the students are not seated yet.',
                'allocated' => 'The students are seated. The plan still follows enrolment changes and can be adjusted.',
                'validated' => 'Final room plan: students and parents see their room and seat, the lists can be printed.',
                'completed' => 'The paper has taken place.',
                'archived' => 'Kept for history only.',
            ],
            'actions' => [
                'allocated>draft' => ['Clear the room plan', 'Every seat is removed; the students will have to be dispersed again.'],
                'validated' => ['Validate the room plan', 'The plan is frozen and announced to students and parents.'],
                'validated>allocated' => ['Unlock the room plan', 'The plan can be changed again and stops being announced as final. A reason is asked.'],
                'completed' => ['Mark the paper as held', 'Possible once the date of the paper has passed.'],
                'archived' => ['Archive the paper', 'The paper is kept for history only.'],
            ],
            'auto' => 'The plan goes from "draft" to "allocated" by itself when the students are dispersed.',
        ],
        'invoice' => [
            'path' => ['unpaid', 'partial', 'paid'],
            'states' => [
                'unpaid' => 'Nothing has been paid yet.',
                'partial' => 'Part of the amount has been paid.',
                'paid' => 'The invoice is fully paid.',
                'cancelled' => 'Cancelled: the amount is no longer due.',
            ],
            'actions' => [
                'cancelled' => ['Cancel the invoice', 'The amount is no longer due. A reason is asked. This cannot be undone.'],
            ],
            'auto' => 'The status follows the payments by itself: record a payment to move it forward.',
        ],
        'staff' => [
            'path' => null,
            'states' => [
                'active' => 'Works at the school.',
                'on_leave' => 'Temporarily absent; the file and assignments are kept.',
                'left' => 'No longer works at the school; the file is kept.',
            ],
            'actions' => [
                'on_leave' => ['Put on leave', 'A reason is asked (e.g. maternity leave, training).'],
                'left' => ['Record the departure', 'The person no longer appears among the active staff. A reason is asked.'],
                'active' => ['Reinstate', 'The person is active again.'],
            ],
        ],
        'student' => [
            'path' => null,
            'states' => [
                'active' => 'Enrolled and attending the school.',
                'suspended' => 'Temporarily excluded.',
                'transferred' => 'Has left for another school.',
                'left' => 'Has left the school.',
                'graduated' => 'Has finished his schooling here.',
                'archived' => 'File archived: hidden from the lists, kept for history.',
            ],
            'actions' => [
                'suspended' => ['Suspend', 'The student is temporarily excluded. A reason is asked.'],
                'transferred' => ['Record a transfer', 'The student leaves for another school. A reason is asked.'],
                'left' => ['Record a departure', 'The student leaves the school. A reason is asked.'],
                'graduated' => ['Mark as graduated', 'The student has finished his schooling here.'],
                'archived' => ['Archive the file', 'The file is hidden from the lists and kept for history.'],
                'active' => ['Reinstate', 'The student is active again.'],
            ],
        ],
        'academic_period' => [
            'path' => ['open', 'closed'],
            'states' => [
                'open' => 'Marks can be entered for this period.',
                'closed' => 'Marks are locked for this period.',
            ],
            'actions' => [
                'closed' => ['Close the period', 'No more marks can be entered for this period.'],
                'open' => ['Reopen the period', 'Marks can be entered again. A reason is asked.'],
            ],
        ],
    ];

    public static function has(string $type): bool
    {
        return isset(self::GUIDES[$type]);
    }

    /** @return list<string>|null */
    public static function path(string $type): ?array
    {
        return self::GUIDES[$type]['path'] ?? null;
    }

    public static function meaning(string $type, ?string $status): ?string
    {
        $text = self::GUIDES[$type]['states'][$status] ?? null;

        return $text ? __($text) : null;
    }

    /** @return array{0:string,1:?string} button label and consequence of going from $from to $to */
    public static function action(string $type, string $from, string $to, string $fallback): array
    {
        $actions = self::GUIDES[$type]['actions'] ?? [];
        $action = $actions[$from.'>'.$to] ?? $actions[$to] ?? null;

        return $action ? [__($action[0]), __($action[1])] : [$fallback, null];
    }

    public static function auto(string $type): ?string
    {
        $text = self::GUIDES[$type]['auto'] ?? null;

        return $text ? __($text) : null;
    }

    /** Every sentence, for the translation files. @return list<string> */
    public static function sentences(): array
    {
        $all = [];
        foreach (self::GUIDES as $guide) {
            $all = array_merge($all, array_values($guide['states']), array_merge(...array_values($guide['actions'] ?: [[]])));
            if (isset($guide['auto'])) {
                $all[] = $guide['auto'];
            }
        }

        return array_values(array_unique($all));
    }
}
