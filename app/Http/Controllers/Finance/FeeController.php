<?php

namespace App\Http\Controllers\Finance;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Finance\Models\FeeStructure;
use App\Domain\Finance\Models\FeeType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);

        return view('finance.fees', [
            'year' => $year,
            'types' => FeeType::orderBy('name')->get(),
            'structures' => FeeStructure::with('feeType', 'schoolClass')->where('academic_year_id', $year->id)->get()->sortBy(fn ($s) => $s->feeType->name),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ]);
    }

    public function storeType(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:30', tenant_unique('fee_types', 'code')],
        ]);
        FeeType::create(['name' => $data['name'], 'code' => strtoupper($data['code'])]);

        return $this->done();
    }

    public function storeStructure(Request $request)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'fee_type_id' => ['required', tenant_exists('fee_types')],
            'class_id' => ['nullable', tenant_exists('classes')],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_on' => ['nullable', 'date'],
        ]);
        FeeStructure::updateOrCreate(
            ['academic_year_id' => $year->id, 'fee_type_id' => $data['fee_type_id'], 'class_id' => $data['class_id'] ?? null],
            ['amount' => $data['amount'], 'due_on' => $data['due_on'] ?? null],
        );

        return $this->done();
    }

    public function destroyStructure(FeeStructure $structure)
    {
        $structure->delete();

        return $this->done('Deleted.');
    }
}
