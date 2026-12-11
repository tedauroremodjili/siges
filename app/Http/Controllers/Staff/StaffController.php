<?php

namespace App\Http\Controllers\Staff;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Examination\Models\ExamRoom;
use App\Infrastructure\Audit\AuditLogger;
use App\Domain\Document\Models\Document;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Staff\Models\TeacherAvailability;
use App\Domain\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use App\Infrastructure\Storage\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $staff = StaffMember::with('subjects', 'user')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('last_name', 'ilike', "%$s%")->orWhere('first_name', 'ilike', "%$s%")->orWhere('staff_number', 'ilike', "%$s%")))
            ->when($request->type === 'teachers', fn ($q) => $q->where('is_teacher', true))
            ->when(in_array($request->status, array_keys(StaffMember::LIFECYCLE), true), fn ($q) => $q->where('status', $request->status))
            ->orderBy('last_name')->paginate(30)->withQueryString();

        return view('staff.index', compact('staff'));
    }

    public function create()
    {
        return view('staff.form', ['member' => new StaffMember(['status' => 'active']), 'subjects' => Subject::where('is_active', true)->orderBy('name')->get(), 'selected' => []]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['photo_path'] = app(PhotoStore::class)->apply($request, null, $this->school()->id, 'staff-photos');
        $member = StaffMember::create(collect($data)->except('subjects')->all());
        $member->subjects()->sync($data['subjects'] ?? []);

        return redirect()->route('staff.show', $member)->with('success', __('Saved.'));
    }

    public function show(Request $request, StaffMember $staff)
    {
        $year = $this->year($request, false);

        return view('staff.show', [
            'member' => $staff->load('subjects', 'availabilities', 'documents.uploader', 'user'),
            'year' => $year,
            'assignments' => $year ? TeacherAssignment::with('schoolClass', 'subject')->where('academic_year_id', $year->id)->where('staff_member_id', $staff->id)->get() : collect(),
            'entries' => $year ? TimetableEntry::with('schoolClass', 'subject', 'classroom')->where('academic_year_id', $year->id)->where('staff_member_id', $staff->id)->orderBy('day_of_week')->orderBy('starts_at')->get() : collect(),
            'categories' => Document::CATEGORIES,
        ]);
    }

    public function edit(StaffMember $staff)
    {
        return view('staff.form', ['member' => $staff, 'subjects' => Subject::where('is_active', true)->orderBy('name')->get(), 'selected' => $staff->subjects()->pluck('subjects.id')->all()]);
    }

    public function update(Request $request, StaffMember $staff)
    {
        $data = $this->validated($request, $staff);
        $data['photo_path'] = app(PhotoStore::class)->apply($request, $staff->photo_path, $this->school()->id, 'staff-photos');
        $staff->update(collect($data)->except('subjects')->all());
        $staff->subjects()->sync($data['subjects'] ?? []);

        return redirect()->route('staff.show', $staff)->with('success', __('Saved.'));
    }

    public function addAvailability(Request $request, StaffMember $staff)
    {
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);
        $staff->availabilities()->create($data);

        return $this->done('Availability added.');
    }

    /** Deactivation = the staff member's departure: kept in the records, out of the active staff. */
    public function deactivate(Request $request, StaffMember $staff)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], ['reason.required' => __('Give the reason for the departure.')]);
        $staff->transitionTo('left', $data['reason']);

        return $this->done(__(':name is deactivated (departure recorded).', ['name' => $staff->full_name]));
    }

    public function reactivate(StaffMember $staff)
    {
        $staff->transitionTo('active');

        return $this->done(__(':name is active again.', ['name' => $staff->full_name]));
    }

    /**
     * Deletion is only for a record created by mistake: as soon as the person has a
     * history (classes, timetable, marks, exam supervision, user account), the record is
     * kept and the departure is recorded instead.
     */
    public function destroy(StaffMember $staff, AuditLogger $audit)
    {
        if ($reasons = $this->history($staff)) {
            return back()->with('error', __(':name cannot be deleted because of their history (:what). Deactivate them instead: the record is kept.', [
                'name' => $staff->full_name, 'what' => implode(', ', $reasons),
            ]));
        }
        $audit->log('staff.deleted', $staff, ['staff_number' => $staff->staff_number, 'name' => $staff->full_name]);
        $staff->delete();

        return redirect()->route('staff.index')->with('success', __(':name is deleted.', ['name' => $staff->full_name]));
    }

    /** @return list<string> what ties the staff member to the school's records */
    private function history(StaffMember $staff): array
    {
        return array_keys(array_filter([
            __('teaching assignments') => TeacherAssignment::where('staff_member_id', $staff->id)->exists(),
            __('timetable') => TimetableEntry::where('staff_member_id', $staff->id)->exists(),
            __('assessments') => Assessment::where('staff_member_id', $staff->id)->exists(),
            __('exam supervision') => ExamRoom::where('supervisor_id', $staff->id)->exists(),
            __('main teacher of a class') => SchoolClass::where('main_teacher_id', $staff->id)->exists(),
            __('user account') => $staff->user_id !== null,
        ]));
    }

    public function removeAvailability(TeacherAvailability $availability)
    {
        $availability->delete();

        return $this->done('Deleted.');
    }

    private function validated(Request $request, ?StaffMember $member = null): array
    {
        $data = $request->validate([
            'staff_number' => ['required', 'string', 'max:40', tenant_unique('staff_members', 'staff_number', $member?->id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'position' => ['required', 'string', 'max:80'],
            'is_teacher' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string', 'max:255'],
            'hired_on' => ['nullable', 'date'],
            'subjects' => ['nullable', 'array'],
            'subjects.*' => [tenant_exists('subjects')],
            'photo' => PhotoStore::RULES,
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        unset($data['photo'], $data['remove_photo']);
        $data['is_teacher'] = $request->boolean('is_teacher');

        return $data;
    }
}
