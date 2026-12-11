<?php

namespace App\Http\Controllers\Academic;

use App\Domain\Academic\Models\EducationalLevel;
use App\Domain\Academic\Models\Subject;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        return view('academic.subjects.index', ['subjects' => Subject::with('level')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('academic.subjects.form', ['subject' => new Subject(['coefficient' => 1, 'is_active' => true]), 'levels' => EducationalLevel::orderBy('position')->get()]);
    }

    public function store(Request $request)
    {
        Subject::create($this->validated($request));

        return redirect()->route('subjects.index')->with('success', __('Saved.'));
    }

    public function edit(Subject $subject)
    {
        return view('academic.subjects.form', ['subject' => $subject, 'levels' => EducationalLevel::orderBy('position')->get()]);
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($this->validated($request, $subject));

        return redirect()->route('subjects.index')->with('success', __('Saved.'));
    }

    public function destroy(Subject $subject)
    {
        $subject->update(['is_active' => false]);

        return $this->done('Subject deactivated.');
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:20', tenant_unique('subjects', 'code', $subject?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'coefficient' => ['required', 'numeric', 'min:0', 'max:100'],
            'weekly_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'educational_level_id' => ['nullable', tenant_exists('educational_levels')],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['weekly_hours'] ??= 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
