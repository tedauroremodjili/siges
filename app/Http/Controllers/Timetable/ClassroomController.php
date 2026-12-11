<?php

namespace App\Http\Controllers\Timetable;

use App\Domain\Timetable\Models\Classroom;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index()
    {
        return view('timetable.classrooms', ['rooms' => Classroom::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Classroom::create($this->validated($request));

        return $this->done();
    }

    public function update(Request $request, Classroom $classroom)
    {
        $classroom->update($this->validated($request, $classroom));

        return $this->done();
    }

    public function destroy(Classroom $classroom)
    {
        $classroom->update(['is_active' => ! $classroom->is_active]);

        return $this->done();
    }

    private function validated(Request $request, ?Classroom $room = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', tenant_unique('classrooms', 'name', $room?->id)],
            'building' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'exam_capacity' => ['nullable', 'integer', 'min:1', 'max:2000'],
        ]);
    }
}
