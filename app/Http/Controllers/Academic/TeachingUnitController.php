<?php

namespace App\Http\Controllers\Academic;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\TeachingUnit;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Higher education: teaching units (UE), their ECTS credits and the subjects (EC) they group. */
class TeachingUnitController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);
        $classes = SchoolClass::active()->orderBy('name')->get();
        $class = $request->filled('class_id') ? SchoolClass::findOrFail($request->integer('class_id')) : $classes->first();

        $units = $class ? TeachingUnit::with('period', 'classSubjects.subject')->where('academic_year_id', $year->id)
            ->where('class_id', $class->id)->orderBy('position')->orderBy('code')->get() : collect();
        $classSubjects = $class ? ClassSubject::with('subject')->where('academic_year_id', $year->id)->where('class_id', $class->id)->get() : collect();

        return view('academic.teaching-units', [
            'year' => $year, 'classes' => $classes, 'class' => $class, 'units' => $units, 'classSubjects' => $classSubjects,
            'periods' => AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get(),
            'enabled' => (bool) $this->school()->setting('credit_system'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $year = $this->year($request);
        $year->assertWritable();
        $data = $this->validated($request, $year->id);
        $unit = TeachingUnit::create($data + ['academic_year_id' => $year->id, 'position' => TeachingUnit::where('class_id', $data['class_id'])->where('academic_year_id', $year->id)->max('position') + 1]);
        $audit->log('teaching_unit.created', $unit, ['credits' => $unit->credits]);

        return redirect()->route('teaching-units.index', ['class_id' => $unit->class_id])->with('success', __('Saved.'));
    }

    public function update(Request $request, TeachingUnit $teachingUnit)
    {
        $teachingUnit->update($this->validated($request, $teachingUnit->academic_year_id, $teachingUnit));

        return back()->with('success', __('Saved.'));
    }

    public function destroy(TeachingUnit $teachingUnit)
    {
        $teachingUnit->delete(); // its subjects are simply detached (nullOnDelete)

        return back()->with('success', __('Deleted.'));
    }

    /** Puts the subjects of the class into units. */
    public function assign(Request $request)
    {
        $data = $request->validate(['units' => ['array'], 'units.*' => ['nullable', tenant_exists('teaching_units')]]);
        foreach ($data['units'] ?? [] as $classSubjectId => $unitId) {
            $cs = ClassSubject::findOrFail((int) $classSubjectId);
            $unit = $unitId ? TeachingUnit::findOrFail((int) $unitId) : null;
            abort_if($unit && ($unit->class_id !== $cs->class_id || $unit->academic_year_id !== $cs->academic_year_id), 422);
            $cs->update(['teaching_unit_id' => $unit?->id]);
        }

        return back()->with('success', __('Saved.'));
    }

    private function validated(Request $request, int $yearId, ?TeachingUnit $unit = null): array
    {
        $classId = $unit?->class_id ?? $request->integer('class_id');

        return $request->validate([
            'class_id' => [$unit ? 'prohibited' : 'required', tenant_exists('classes')],
            'code' => ['required', 'string', 'max:20', Rule::unique('teaching_units', 'code')->where('academic_year_id', $yearId)->where('class_id', $classId)->ignore($unit?->id)],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'numeric', 'min:0.5', 'max:60'],
            'academic_period_id' => ['nullable', Rule::exists('academic_periods', 'id')->where('academic_year_id', $yearId)],
            'pass_mark' => ['nullable', 'numeric', 'min:0'],
            'eliminatory_mark' => ['nullable', 'numeric', 'min:0'],
        ]);
    }
}
