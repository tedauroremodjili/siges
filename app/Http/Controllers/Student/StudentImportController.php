<?php

namespace App\Http\Controllers\Student;

use App\Application\Import\StudentImportService;
use App\Domain\Academic\Models\AcademicYear;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StudentImportController extends Controller
{
    public function create(Request $request)
    {
        return view('students.import', ['rows' => null, 'year' => $this->year($request)]);
    }

    public function template(Request $request)
    {
        return \App\Infrastructure\Spreadsheet\TableExport::download('students-template', __('Students'), StudentImportService::COLUMNS,
            [['Jean', 'MBARGA', 'M', '12/03/2012', 'Yaoundé', 'Grade 6', '699000000', '', 'Paul MBARGA', '677000000']],
            $request->input('format') === 'csv' ? 'csv' : 'xlsx');
    }

    public function analyse(Request $request, StudentImportService $service)
    {
        $request->validate(['file' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120']]);
        $file = $request->file('file');
        $rows = $service->analyse($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        $request->session()->put('student_import', $rows);

        return view('students.import', ['rows' => $rows, 'year' => $this->year($request)]);
    }

    public function confirm(Request $request, StudentImportService $service)
    {
        $rows = $request->session()->pull('student_import');
        abort_unless(is_array($rows), 419);
        $data = $request->validate(['academic_year_id' => ['required', tenant_exists('academic_years')]]);
        $count = $service->import($rows, AcademicYear::findOrFail($data['academic_year_id']));

        return redirect()->route('students.index')->with('success', __(':count student(s) imported.', ['count' => $count]));
    }
}
