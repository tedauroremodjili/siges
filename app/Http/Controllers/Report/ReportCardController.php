<?php

namespace App\Http\Controllers\Report;

use App\Application\Report\ReportCardService;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Report\Models\ReportCard;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Http\Controllers\Controller;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportCardController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);
        $periods = AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get();
        $classes = SchoolClass::active()->orderBy('name')->get();
        $class = $request->filled('class_id') ? SchoolClass::findOrFail($request->integer('class_id')) : null;
        $period = $this->period($request, $year);
        $cards = collect();

        if ($class) {
            $cards = ReportCard::with('student')->where('class_id', $class->id)->where('academic_year_id', $year->id)
                ->where('academic_period_id', $period?->id)->where('is_current', true)
                ->orderByRaw('rank is null, rank')->get();
        }

        return view('reports.index', compact('year', 'periods', 'classes', 'class', 'period', 'cards'));
    }

    public function generate(Request $request, ReportCardService $service)
    {
        $year = $this->year($request);
        $request->validate(['class_id' => ['required', tenant_exists('classes')], 'correction' => ['nullable', 'boolean']]);
        $counts = $service->generate($this->school(), SchoolClass::findOrFail($request->integer('class_id')), $year, $this->period($request, $year), $request->user(), $request->boolean('correction'));

        return $this->done(__('Report cards: :created created, :regenerated regenerated, :versioned new versions, :skipped skipped (in validation or published).', $counts));
    }

    public function bulk(Request $request, ReportCardService $service)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'class_id' => ['required', tenant_exists('classes')],
            'from' => ['required', Rule::in(ReportCard::FLOW)],
            'to' => ['required', Rule::in(ReportCard::FLOW)],
        ]);
        $count = $service->bulkTransition(SchoolClass::findOrFail($data['class_id']), $year, $this->period($request, $year), $data['from'], $data['to'], $request->user());

        return $this->done(__(':count report card(s) updated.', ['count' => $count]));
    }

    public function show(ReportCard $reportCard)
    {
        $reportCard->load('student', 'schoolClass', 'period', 'academicYear', 'details', 'approvals.user');
        $versions = ReportCard::where('student_id', $reportCard->student_id)->where('academic_year_id', $reportCard->academic_year_id)
            ->where('academic_period_id', $reportCard->academic_period_id)->orderByDesc('version')->get();

        return view('reports.show', ['card' => $reportCard, 'versions' => $versions]);
    }

    public function update(Request $request, ReportCard $reportCard)
    {
        if (! $reportCard->isEditable()) {
            throw new BusinessRuleViolation(__('Only draft report cards can be edited.'));
        }
        $data = $request->validate([
            'appreciation' => ['nullable', 'string', 'max:500'],
            'decision' => ['nullable', 'string', 'max:60'],
            'details' => ['array'],
            'details.*' => ['nullable', 'string', 'max:255'],
        ]);
        $reportCard->update(['appreciation' => $data['appreciation'], 'decision' => $data['decision']]);
        foreach ($reportCard->details as $detail) {
            if (array_key_exists($detail->id, $data['details'] ?? [])) {
                $detail->update(['appreciation' => $data['details'][$detail->id]]);
            }
        }

        return $this->done();
    }

    public function transition(Request $request, ReportCard $reportCard, ReportCardService $service)
    {
        $data = $request->validate(['to' => ['required', Rule::in(ReportCard::FLOW)], 'comment' => ['nullable', 'string', 'max:255']]);
        $service->transition($reportCard, $data['to'], $request->user(), $data['comment'] ?? null);

        return $this->done('Status updated.');
    }

    public function pdf(ReportCard $reportCard, PdfRenderer $pdf)
    {
        $reportCard->load('student', 'schoolClass.mainTeacher', 'period', 'academicYear', 'details');

        return $pdf->download('pdf.report-card', ['cards' => collect([$reportCard]), 'school' => $this->school()],
            'report-card-'.$reportCard->student->matricule.'-v'.$reportCard->version.'.pdf');
    }

    /** A whole class is a heavy PDF: it is generated in the background ("My documents"). */
    public function classPdf(Request $request, \App\Application\Document\DocumentGenerator $generator)
    {
        $year = $this->year($request);
        $class = SchoolClass::findOrFail($request->integer('class_id'));
        $period = $this->period($request, $year);
        $exists = ReportCard::where('class_id', $class->id)->where('academic_year_id', $year->id)
            ->where('academic_period_id', $period?->id)->where('is_current', true)->exists();
        if (! $exists) {
            throw new BusinessRuleViolation(__('No report card to print.'));
        }

        $generator->request('report_cards.class', [
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'academic_period_id' => $period?->id,
            'validated_only' => $request->boolean('validated_only'),
        ], __('Report cards — :class — :period', ['class' => $class->name, 'period' => $period?->name ?? __('Annual')]));

        return redirect()->route('generated-documents.index')->with('success', __('The document is being prepared; you will be notified when it is ready.'));
    }
}
