<?php

namespace App\Http\Controllers;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function school(): School
    {
        return tenant()->require();
    }

    /** Year chosen with ?year_id=, otherwise the active year, otherwise the most recent. */
    protected function year(?Request $request = null, bool $required = true): ?AcademicYear
    {
        $request ??= request();
        $year = null;
        if ($request->filled('year_id')) {
            $year = AcademicYear::find($request->integer('year_id'));
        }
        $year ??= AcademicYear::where('status', 'active')->first() ?? AcademicYear::latest('starts_on')->first();

        if (! $year && $required) {
            throw new BusinessRuleViolation(__('Create and activate an academic year first.'));
        }

        return $year;
    }

    protected function period(Request $request, AcademicYear $year): ?AcademicPeriod
    {
        if ($request->input('period_id') === 'annual') {
            return null;
        }

        return $request->filled('period_id')
            ? AcademicPeriod::where('academic_year_id', $year->id)->findOrFail($request->integer('period_id'))
            : AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->first();
    }

    protected function done(string $message = 'Saved.')
    {
        return back()->with('success', __($message));
    }
}
