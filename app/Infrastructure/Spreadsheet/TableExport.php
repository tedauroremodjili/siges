<?php

namespace App\Infrastructure\Spreadsheet;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** One table, downloaded as Excel (.xlsx) or CSV (UTF-8, ";" for Excel in French locales). */
final class TableExport
{
    public const FORMATS = ['xlsx', 'csv'];

    /**
     * @param  list<string>  $header
     * @param  iterable<array<int,mixed>>  $rows
     */
    public static function download(string $basename, string $sheetName, array $header, iterable $rows, string $format = 'xlsx'): Response
    {
        if ($format === 'csv') {
            return new StreamedResponse(function () use ($header, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $header, ';');
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row), ';');
                }
                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$basename.'.csv"',
            ]);
        }

        return new Response(XlsxWriter::build($sheetName, $header, $rows), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$basename.'.xlsx"',
        ]);
    }

    /** Rows of an uploaded CSV or XLSX file (first row = header). @return list<list<string>> */
    public static function readRows(string $path, string $extension): array
    {
        if (strtolower($extension) === 'xlsx') {
            return XlsxReader::rows($path);
        }
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($handle);
        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($v) => (string) $v, $data);
        }
        fclose($handle);
        if (isset($rows[0][0])) {
            $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        }

        return $rows;
    }
}
