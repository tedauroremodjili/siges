<?php

namespace App\Http\Controllers\Finance;

use App\Domain\Finance\Models\Invoice;
use App\Domain\Finance\Models\Payment;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceReportController extends Controller
{
    public function index(Request $request)
    {
        return view('finance.reports', $this->data($request));
    }

    public function export(Request $request)
    {
        $d = $this->data($request);

        $lines = collect($d['debtors'])->map(fn ($i) => [$i->number, $i->student->matricule, $i->student->full_name, $i->enrollment?->schoolClass?->name, $i->total, $i->paid, $i->balance(), $i->status]);

        return \App\Infrastructure\Spreadsheet\TableExport::download('debtors-'.now()->format('Ymd'), __('Debtors'),
            ['invoice', 'matricule', 'student', 'class', 'total', 'paid', 'balance', 'status'], $lines,
            $request->input('format') === 'csv' ? 'csv' : 'xlsx');
    }

    private function data(Request $request): array
    {
        $year = $this->year($request);
        $from = $request->date('from') ?? Carbon::parse($year->starts_on);
        $to = $request->date('to') ?? today();

        $invoices = Invoice::where('academic_year_id', $year->id)->where('status', '!=', 'cancelled');
        $payments = Payment::where('status', 'valid')->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()]);

        $byClass = Invoice::query()
            ->join('student_enrollments', 'student_enrollments.id', '=', 'student_invoices.student_enrollment_id')
            ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->where('student_invoices.academic_year_id', $year->id)->where('student_invoices.status', '!=', 'cancelled')
            ->groupBy('classes.name')->orderBy('classes.name')
            ->selectRaw('classes.name as class, count(*) as invoices, sum(total) as billed, sum(paid) as collected')->get();

        $daily = (clone $payments)->selectRaw('paid_on as day, sum(amount) as total, count(*) as count')->groupBy('paid_on')->orderByDesc('paid_on')->limit(31)->get();
        $monthly = (clone $payments)->selectRaw("to_char(paid_on, 'YYYY-MM') as month, sum(amount) as total, count(*) as count")->groupBy(DB::raw("to_char(paid_on, 'YYYY-MM')"))->orderBy('month')->get();
        $methods = (clone $payments)->selectRaw('method, sum(amount) as total')->groupBy('method')->get();

        return [
            'year' => $year, 'from' => $from, 'to' => $to,
            'totals' => [
                'billed' => (float) (clone $invoices)->sum('total'),
                'collected' => (float) (clone $invoices)->sum('paid'),
                'period' => (float) (clone $payments)->sum('amount'),
            ],
            'byClass' => $byClass, 'daily' => $daily, 'monthly' => $monthly, 'methods' => $methods,
            'debtors' => (clone $invoices)->with('student', 'enrollment.schoolClass')->whereIn('status', ['unpaid', 'partial'])
                ->orderByRaw('total - paid desc')->get(),
        ];
    }
}
