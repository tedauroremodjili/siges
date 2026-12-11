<?php

namespace App\Http\Controllers\Assessment;

use App\Application\Grading\ClassResultsService;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ResultsController extends Controller
{
    public function index(Request $request, ClassResultsService $service)
    {
        $year = $this->year($request);
        $periods = AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get();
        $classes = SchoolClass::active()->orderBy('name')->get();
        $results = null;

        if ($request->filled('class_id')) {
            $class = SchoolClass::findOrFail($request->integer('class_id'));
            $results = $service->compute($this->school(), $class, $year, $this->period($request, $year), ! $request->boolean('provisional'));
        }

        return view('assessment.results', compact('year', 'periods', 'classes', 'results'));
    }

    public function export(Request $request, ClassResultsService $service)
    {
        $year = $this->year($request);
        $class = SchoolClass::findOrFail($request->integer('class_id'));
        $r = $service->compute($this->school(), $class, $year, $this->period($request, $year), ! $request->boolean('provisional'));

        $header = array_merge(['rank', 'matricule', 'student'], array_values(array_map(fn ($s) => $s['code'].' (x'.$s['coefficient'].')', $r['subjects'])), ['average']);
        foreach ($r['units'] as $u) {
            $header[] = $u['code'].' ('.$u['credits'].' ECTS)';
        }
        if ($r['units']) {
            $header[] = 'credits';
        }
        $lines = collect($r['students'])->sortBy(fn ($s) => $s['rank'] ?? PHP_INT_MAX)->map(fn ($row) => array_merge(
            [$row['rank'], $row['student']->matricule, $row['student']->full_name],
            array_map(fn ($sid) => $row['subjects'][$sid]['average'], array_keys($r['subjects'])),
            [$row['general']],
            array_map(fn ($uid) => $row['units'][$uid]['average'], array_keys($r['units'])),
            $r['units'] ? [$row['credits_earned']] : [],
        ));

        return \App\Infrastructure\Spreadsheet\TableExport::download('results-'.str($class->name)->slug(), $class->name, $header, $lines,
            $request->input('format') === 'csv' ? 'csv' : 'xlsx');
    }
}
