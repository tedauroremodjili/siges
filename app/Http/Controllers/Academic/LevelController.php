<?php

namespace App\Http\Controllers\Academic;

use App\Domain\Academic\Models\EducationalLevel;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function index()
    {
        return view('academic.levels', ['levels' => EducationalLevel::withCount('classes')->orderBy('position')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', tenant_unique('educational_levels', 'name')],
            'position' => ['nullable', 'integer', 'min:1'],
        ]);
        EducationalLevel::create($data + ['position' => $data['position'] ?? EducationalLevel::max('position') + 1]);

        return $this->done();
    }

    public function update(Request $request, EducationalLevel $level)
    {
        $level->update($request->validate([
            'name' => ['required', 'string', 'max:80', tenant_unique('educational_levels', 'name', $level->id)],
            'position' => ['required', 'integer', 'min:1'],
        ]));

        return $this->done();
    }

    public function destroy(EducationalLevel $level)
    {
        $level->delete();

        return $this->done('Deleted.');
    }
}
