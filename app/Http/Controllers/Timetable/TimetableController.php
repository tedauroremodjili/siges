<?php

namespace App\Http\Controllers\Timetable;

use App\Application\Timetable\ConflictChecker;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Timetable\Models\Classroom;
use App\Domain\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        return view('timetable.index', $this->grid($request) + [
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'teachers' => StaffMember::teachers()->orderBy('last_name')->get(),
            'rooms' => Classroom::where('is_active', true)->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function pdf(Request $request, PdfRenderer $pdf)
    {
        $data = $this->grid($request);
        abort_unless($data['target'], 404);

        return $pdf->download('pdf.timetable', $data + ['school' => $this->school()], 'timetable-'.str($data['title'])->slug().'.pdf', 'landscape');
    }

    public function store(Request $request, ConflictChecker $checker)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'class_id' => ['required', tenant_exists('classes')],
            'subject_id' => ['required', tenant_exists('subjects')],
            'staff_member_id' => ['nullable', tenant_exists('staff_members')],
            'classroom_id' => ['nullable', tenant_exists('classrooms')],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);
        $data['academic_year_id'] = $year->id;
        // Default to the assigned teacher of that subject in that class.
        $data['staff_member_id'] ??= TeacherAssignment::where('academic_year_id', $year->id)->where('class_id', $data['class_id'])->where('subject_id', $data['subject_id'])->value('staff_member_id');

        $conflicts = $checker->check($data);
        if ($conflicts) {
            throw new BusinessRuleViolation(__('The slot was not saved because of conflicts:'), $conflicts);
        }
        TimetableEntry::create($data);

        return $this->done('Slot added.');
    }

    public function destroy(TimetableEntry $entry)
    {
        $entry->delete();

        return $this->done('Deleted.');
    }

    private function grid(Request $request): array
    {
        $year = $this->year($request);
        $view = in_array($request->view, ['class', 'teacher', 'room'], true) ? $request->view : 'class';
        $target = null;
        $title = '';
        $query = TimetableEntry::with('schoolClass', 'subject', 'teacher', 'classroom')->where('academic_year_id', $year->id);

        if ($request->filled('id')) {
            [$target, $column, $title] = match ($view) {
                'class' => [$t = SchoolClass::findOrFail($request->integer('id')), 'class_id', $t->name],
                'teacher' => [$t = StaffMember::findOrFail($request->integer('id')), 'staff_member_id', $t->full_name],
                'room' => [$t = Classroom::findOrFail($request->integer('id')), 'classroom_id', $t->name],
            };
            $query->where($column, $target->id);
        }
        $entries = $target ? $query->orderBy('starts_at')->get() : collect();
        $days = range(1, max(6, (int) ($entries->max('day_of_week') ?? 5)));

        return [
            'year' => $year, 'view' => $view, 'target' => $target, 'title' => $title,
            'entries' => $entries->groupBy('day_of_week'), 'days' => $days,
            'slots' => $entries->map(fn ($e) => substr($e->starts_at, 0, 5).'-'.substr($e->ends_at, 0, 5))->unique()->sort()->values(),
        ];
    }
}
