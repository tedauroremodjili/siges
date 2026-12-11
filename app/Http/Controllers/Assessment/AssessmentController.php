<?php

namespace App\Http\Controllers\Assessment;

use App\Application\Assessment\GradeEntryService;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Assessment\Enums\AssessmentStatus;
use App\Domain\Assessment\Enums\GradeStatus;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);
        $user = $request->user();
        $onlyMine = ! $user->can('grades.validate') && $user->staffMember;

        $assessments = Assessment::with('category', 'schoolClass', 'subject', 'period', 'teacher')->withCount('grades')
            ->where('academic_year_id', $year->id)
            ->when($onlyMine, fn ($q) => $q->where('staff_member_id', $user->staffMember->id))
            ->when($request->class_id, fn ($q, $v) => $q->where('class_id', $v))
            ->when($request->period_id, fn ($q, $v) => $q->where('academic_period_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('held_on')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('assessment.assessments.index', [
            'assessments' => $assessments, 'year' => $year,
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'periods' => AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $year = $this->year($request);

        return view('assessment.assessments.form', ['assessment' => new Assessment([
            'max_mark' => $this->school()->scale(), 'coefficient' => 1, 'held_on' => today(),
            'class_id' => $request->class_id, 'subject_id' => $request->subject_id,
        ])] + $this->options($request, $year));
    }

    public function store(Request $request)
    {
        $year = $this->year($request);
        $data = $this->validated($request, $year);
        $this->ensureTeacherScope($request, $data, $year->id);
        $assessment = Assessment::create($data + ['academic_year_id' => $year->id, 'status' => AssessmentStatus::Draft]);

        return redirect()->route('assessments.show', $assessment)->with('success', __('Assessment created. You can now enter the marks.'));
    }

    public function show(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        $assessment->load('category', 'schoolClass', 'subject', 'period', 'teacher', 'grades.histories.author');

        return view('assessment.assessments.show', [
            'assessment' => $assessment,
            'participants' => $service->participants($assessment),
            'grades' => $assessment->grades->keyBy('student_id'),
            'canEdit' => $service->canEdit($request->user(), $assessment),
            'statuses' => GradeStatus::cases(),
        ]);
    }

    public function edit(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        abort_unless($assessment->status->isEditable() && $service->canEdit($request->user(), $assessment), 403);

        return view('assessment.assessments.form', compact('assessment') + $this->options($request, $assessment->academicYear));
    }

    public function update(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        abort_unless($assessment->status->isEditable() && $service->canEdit($request->user(), $assessment), 403);
        $data = $this->validated($request, $assessment->academicYear);
        $this->ensureTeacherScope($request, $data, $assessment->academic_year_id);
        if ((float) $data['max_mark'] < (float) $assessment->grades()->max('mark')) {
            throw new BusinessRuleViolation(__('The maximum mark cannot be lower than a mark already entered.'));
        }
        $assessment->update($data);
        // keep the percentage conversion consistent with the new maximum
        foreach ($assessment->grades as $g) {
            $g->update(['percentage' => \App\Domain\Assessment\Models\Grade::toPercentage($g->mark, $assessment->max_mark)]);
        }

        return redirect()->route('assessments.show', $assessment)->with('success', __('Saved.'));
    }

    public function destroy(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        abort_unless($assessment->status->isEditable() && $service->canEdit($request->user(), $assessment), 403);
        $assessment->delete();

        return redirect()->route('assessments.index')->with('success', __('Deleted.'));
    }

    public function saveGrades(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        abort_unless($service->canEdit($request->user(), $assessment), 403);
        $data = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.mark' => ['nullable', 'string', 'max:10'],
            'grades.*.status' => ['required', Rule::in(GradeStatus::values())],
            'grades.*.comment' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $count = $service->save($assessment, $data['grades'], $request->user(), $data['reason'] ?? null);

        if ($request->boolean('submit')) {
            $service->transition($assessment->fresh(), AssessmentStatus::Submitted, $request->user());

            return $this->done('Marks submitted for validation.');
        }

        return $this->done(__(':count mark(s) saved as draft.', ['count' => $count]));
    }

    public function transition(Request $request, Assessment $assessment, GradeEntryService $service)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AssessmentStatus::class)]]);
        if ($data['status'] === 'submitted') {
            abort_unless($service->canEdit($request->user(), $assessment), 403);
        }
        $service->transition($assessment, AssessmentStatus::from($data['status']), $request->user());

        return $this->done('Status updated.');
    }

    private function options(Request $request, $year): array
    {
        $user = $request->user();
        $staff = $user->staffMember;
        $restricted = ! $user->can('grades.validate') && $staff;

        return [
            'year' => $year,
            'categories' => AssessmentCategory::where('is_active', true)->orderBy('position')->get(),
            'periods' => AcademicPeriod::where('academic_year_id', $year->id)->where('is_closed', false)->orderBy('position')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'teachers' => $restricted ? collect([$staff]) : StaffMember::teachers()->orderBy('last_name')->get(),
            'myAssignments' => $restricted ? TeacherAssignment::with('schoolClass', 'subject')->where('academic_year_id', $year->id)->where('staff_member_id', $staff->id)->get() : null,
        ];
    }

    private function validated(Request $request, $year): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assessment_category_id' => ['required', tenant_exists('assessment_categories')],
            'academic_period_id' => ['required', Rule::exists('academic_periods', 'id')->where('academic_year_id', $year->id)->where('is_closed', false)],
            'class_id' => ['required', tenant_exists('classes')],
            'subject_id' => ['required', tenant_exists('subjects')],
            'staff_member_id' => ['nullable', tenant_exists('staff_members')],
            'held_on' => ['nullable', 'date'],
            'max_mark' => ['required', 'numeric', 'min:1', 'max:1000'],
            'coefficient' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    /** A teacher can only create assessments for the classes/subjects assigned to them. */
    private function ensureTeacherScope(Request $request, array &$data, int $yearId): void
    {
        $user = $request->user();
        if ($user->can('grades.validate')) {
            return;
        }
        $staff = $user->staffMember;
        abort_unless($staff, 403);
        $assigned = TeacherAssignment::where('academic_year_id', $yearId)->where('staff_member_id', $staff->id)
            ->where('class_id', $data['class_id'])->where('subject_id', $data['subject_id'])->exists();
        if (! $assigned) {
            throw new BusinessRuleViolation(__('You are not assigned to this class and subject.'));
        }
        $data['staff_member_id'] = $staff->id;
    }
}
