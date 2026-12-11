<?php

namespace App\Http\Controllers\Staff;

use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Teacher -> class/subject assignments, per academic year. */
class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);

        return view('staff.assignments', [
            'year' => $year,
            'assignments' => TeacherAssignment::with('teacher', 'schoolClass', 'subject')->where('academic_year_id', $year->id)
                ->get()->sortBy(fn ($a) => $a->schoolClass->name.$a->subject->name),
            'teachers' => StaffMember::teachers()->with('subjects')->orderBy('last_name')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'staff_member_id' => ['required', tenant_exists('staff_members')],
            'class_id' => ['required', tenant_exists('classes')],
            'subject_id' => ['required', tenant_exists('subjects')],
        ]);
        $request->validate(['subject_id' => [Rule::unique('teacher_assignments')->where('academic_year_id', $year->id)->where('class_id', $data['class_id'])]],
            ['subject_id.unique' => __('This subject already has a teacher in this class.')]);

        TeacherAssignment::create($data + ['academic_year_id' => $year->id]);
        // Make sure the subject is part of the class programme for the year.
        $subject = Subject::find($data['subject_id']);
        ClassSubject::firstOrCreate(
            ['academic_year_id' => $year->id, 'class_id' => $data['class_id'], 'subject_id' => $data['subject_id']],
            ['coefficient' => $subject->coefficient, 'weekly_hours' => $subject->weekly_hours],
        );

        return $this->done('Assignment saved.');
    }

    public function destroy(TeacherAssignment $assignment)
    {
        $assignment->delete();

        return $this->done('Deleted.');
    }
}
