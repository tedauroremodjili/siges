<?php

namespace App\Http\Controllers\Assessment;

use App\Application\Assessment\WorkflowService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\EducationalLevel;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Assessment\Models\AssessmentWorkflow;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = AssessmentWorkflow::with('steps.category', 'academicYear', 'level', 'schoolClass', 'subject')
            ->orderByDesc('is_active')->orderBy('name')->orderByDesc('version')->get();

        return view('assessment.workflows.index', compact('workflows'));
    }

    public function create()
    {
        return view('assessment.workflows.form', ['workflow' => new AssessmentWorkflow] + $this->options());
    }

    public function store(Request $request, WorkflowService $service)
    {
        [$attributes, $steps] = $this->validated($request);
        $workflow = $service->save(null, $attributes, $steps);

        return redirect()->route('workflows.show', $workflow)->with('success', __('Workflow saved.'));
    }

    public function show(AssessmentWorkflow $workflow)
    {
        $versions = AssessmentWorkflow::with('steps.category')->where('lineage', $workflow->lineage)->orderByDesc('version')->get();

        return view('assessment.workflows.show', ['workflow' => $workflow->load('steps.category'), 'versions' => $versions]);
    }

    public function edit(AssessmentWorkflow $workflow)
    {
        abort_unless($workflow->is_active, 403, __('Only the active version can be modified.'));

        return view('assessment.workflows.form', ['workflow' => $workflow->load('steps')] + $this->options());
    }

    public function update(Request $request, AssessmentWorkflow $workflow, WorkflowService $service)
    {
        [$attributes, $steps] = $this->validated($request);
        $new = $service->save($workflow, $attributes, $steps);

        return redirect()->route('workflows.show', $new)->with('success', __('New version :v created; previous results keep the old version.', ['v' => $new->version]));
    }

    public function deactivate(AssessmentWorkflow $workflow)
    {
        $workflow->update(['is_active' => ! $workflow->is_active]);

        return $this->done();
    }

    private function options(): array
    {
        return [
            'categories' => AssessmentCategory::where('is_active', true)->orderBy('position')->get(),
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
            'levels' => EducationalLevel::orderBy('position')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'academic_year_id' => ['nullable', tenant_exists('academic_years')],
            'educational_level_id' => ['nullable', tenant_exists('educational_levels')],
            'class_id' => ['nullable', tenant_exists('classes')],
            'subject_id' => ['nullable', tenant_exists('subjects')],
            'steps' => ['required', 'array'],
            'steps.*.category_id' => ['nullable', tenant_exists('assessment_categories')],
            'steps.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $steps = collect($data['steps'])->filter(fn ($s) => ! empty($s['category_id']))
            ->map(fn ($s) => ['category_id' => (int) $s['category_id'], 'weight' => (float) ($s['weight'] ?? 0)])->values()->all();

        return [collect($data)->except('steps')->all(), $steps];
    }
}
