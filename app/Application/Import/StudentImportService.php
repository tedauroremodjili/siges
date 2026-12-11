<?php

namespace App\Application\Import;

use App\Application\Student\EnrollmentService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Student\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Two-step CSV import: analyse() checks every row (required fields, class, dates,
 * duplicates in file and in database) and nothing is saved until import() is confirmed.
 * Columns: first_name,last_name,gender,birth_date,birth_place,class,phone,email,guardian_name,guardian_phone
 */
class StudentImportService
{
    public const COLUMNS = ['first_name', 'last_name', 'gender', 'birth_date', 'birth_place', 'class', 'phone', 'email', 'guardian_name', 'guardian_phone'];

    public function __construct(private readonly EnrollmentService $enrollments) {}

    /** @param  string  $extension  csv | txt | xlsx */
    public function analyse(string $path, string $extension = 'csv'): array
    {
        $lines = \App\Infrastructure\Spreadsheet\TableExport::readRows($path, $extension);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($lines) ?? []);

        $classes = SchoolClass::active()->get()->keyBy(fn ($c) => mb_strtolower(trim($c->name)));
        $rows = [];
        $seen = [];
        $line = 1;
        foreach ($lines as $data) {
            $line++;
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach (self::COLUMNS as $col) {
                $idx = array_search($col, $header, true);
                $row[$col] = $idx === false ? null : trim((string) ($data[$idx] ?? ''));
            }
            $errors = [];
            if (! $row['first_name'] || ! $row['last_name']) {
                $errors[] = __('First and last name are required.');
            }
            $class = $classes[mb_strtolower((string) $row['class'])] ?? null;
            if (! $class) {
                $errors[] = __('Unknown class ":class".', ['class' => $row['class']]);
            }
            $row['class_id'] = $class?->id;
            if ($row['birth_date']) {
                try {
                    // Excel stores dates as serial numbers; text dates are d/m/Y or ISO.
                    $row['birth_date'] = \App\Infrastructure\Spreadsheet\XlsxReader::excelDate($row['birth_date'])
                        ?? (str_contains($row['birth_date'], '/')
                            ? Carbon::createFromFormat('d/m/Y', $row['birth_date'])->toDateString()
                            : Carbon::parse($row['birth_date'])->toDateString());
                } catch (Throwable) {
                    $errors[] = __('Invalid birth date.');
                }
            }
            $row['gender'] = $row['gender'] ? strtoupper(substr($row['gender'], 0, 1)) : null;
            if ($row['gender'] && ! in_array($row['gender'], ['M', 'F'], true)) {
                $errors[] = __('Gender must be M or F.');
            }
            $key = mb_strtolower($row['last_name'].'|'.$row['first_name'].'|'.$row['birth_date']);
            if (isset($seen[$key])) {
                $errors[] = __('Duplicate of line :line.', ['line' => $seen[$key]]);
            }
            $seen[$key] = $line;
            if ($row['first_name'] && $row['last_name'] && Student::whereRaw('lower(first_name) = ?', [mb_strtolower($row['first_name'])])
                ->whereRaw('lower(last_name) = ?', [mb_strtolower($row['last_name'])])
                ->when($row['birth_date'] && ! $errors, fn ($q) => $q->whereDate('birth_date', $row['birth_date']))->exists()) {
                $errors[] = __('A student with this name already exists.');
            }
            $rows[] = ['line' => $line, 'data' => $row, 'errors' => $errors];
        }

        return $rows;
    }

    /** Imports only the valid rows. */
    public function import(array $rows, AcademicYear $year): int
    {
        return DB::transaction(function () use ($rows, $year) {
            $count = 0;
            foreach ($rows as $row) {
                if ($row['errors']) {
                    continue;
                }
                $d = $row['data'];
                $this->enrollments->register(
                    ['first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'gender' => $d['gender'],
                        'birth_date' => $d['birth_date'] ?: null, 'birth_place' => $d['birth_place'], 'phone' => $d['phone'], 'email' => $d['email']],
                    $d['guardian_name'] ? ['full_name' => $d['guardian_name'], 'phone' => $d['guardian_phone']] : null,
                    $year,
                    SchoolClass::findOrFail($d['class_id']),
                );
                $count++;
            }

            return $count;
        });
    }
}
