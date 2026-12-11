<?php

namespace App\Http\Controllers\Academic;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\CalendarEvent;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index()
    {
        return view('academic.years.index', ['years' => AcademicYear::withCount('periods')->orderByDesc('starts_on')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', 'regex:/^\d{4}[-–]\d{4}$/', tenant_unique('academic_years', 'name')],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);
        $data['name'] = str_replace('–', '-', $data['name']);
        $year = AcademicYear::create($data + ['status' => 'planned']);

        return redirect()->route('academic-years.show', $year)->with('success', __('Academic year created.'));
    }

    public function show(AcademicYear $academicYear)
    {
        $academicYear->load('periods', 'events');

        return view('academic.years.show', ['year' => $academicYear]);
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);
        $academicYear->update($data);

        return $this->done();
    }

    public function activate(AcademicYear $academicYear)
    {
        $academicYear->activate();

        return $this->done('Academic year activated.');
    }

    public function close(Request $request, AcademicYear $academicYear)
    {
        $academicYear->close($request->input('reason'));

        return $this->done('Academic year closed.');
    }

    public function storePeriod(Request $request, AcademicYear $academicYear)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('academic_periods', 'name')->where('academic_year_id', $academicYear->id)],
            'type' => ['required', Rule::in(AcademicPeriod::TYPES)],
            'starts_on' => ['required', 'date', 'after_or_equal:'.$academicYear->starts_on->toDateString()],
            'ends_on' => ['required', 'date', 'after:starts_on', 'before_or_equal:'.$academicYear->ends_on->toDateString()],
        ]);
        $academicYear->assertWritable();
        $academicYear->periods()->create($data + ['position' => $academicYear->periods()->max('position') + 1]);

        return $this->done('Period added.');
    }

    public function destroyPeriod(AcademicPeriod $period)
    {
        if (\App\Domain\Assessment\Models\Assessment::where('academic_period_id', $period->id)->exists()) {
            return back()->with('error', __('This period already has assessments; close it instead.'));
        }
        $period->delete();

        return $this->done('Deleted.');
    }

    public function togglePeriod(Request $request, AcademicPeriod $period)
    {
        $period->transitionTo($period->status === 'open' ? 'closed' : 'open', $request->input('reason'));

        return $this->done();
    }

    public function storeEvent(Request $request, AcademicYear $academicYear)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(CalendarEvent::TYPES)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);
        $academicYear->events()->create($data);

        return $this->done('Event added.');
    }

    public function destroyEvent(CalendarEvent $event)
    {
        $event->delete();

        return $this->done('Deleted.');
    }
}
