<?php

namespace App\Http\Controllers\Assessment;

use App\Domain\Assessment\Models\AssessmentCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('assessment.categories', ['categories' => AssessmentCategory::orderBy('position')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        AssessmentCategory::create($data + ['position' => $data['position'] ?? AssessmentCategory::max('position') + 1]);

        return $this->done();
    }

    public function update(Request $request, AssessmentCategory $assessmentCategory)
    {
        $assessmentCategory->update($this->validated($request, $assessmentCategory));

        return $this->done();
    }

    private function validated(Request $request, ?AssessmentCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'alpha_dash', 'max:30', tenant_unique('assessment_categories', 'code', $category?->id)],
            'default_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'position' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
