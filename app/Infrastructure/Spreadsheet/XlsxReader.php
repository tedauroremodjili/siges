<?php

namespace App\Infrastructure\Spreadsheet;

use RuntimeException;
use ZipArchive;

/** Reads the first sheet of an .xlsx file into rows of strings. */
final class XlsxReader
{
    private const MAX_XML_BYTES = 50 * 1024 * 1024; // protects against zip bombs

    /** @return list<list<string>> */
    public static function rows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException(__('The file is not a valid Excel (.xlsx) workbook.'));
        }
        try {
            $shared = [];
            if (($xml = self::entry($zip, 'xl/sharedStrings.xml')) !== null) {
                foreach (self::load($xml)->si as $si) {
                    $shared[] = self::text($si);
                }
            }
            $sheet = self::entry($zip, self::firstSheet($zip));
            if ($sheet === null) {
                throw new RuntimeException(__('The workbook has no sheet.'));
            }

            $rows = [];
            foreach (self::load($sheet)->sheetData->row ?? [] as $row) {
                $values = [];
                $next = 0;
                foreach ($row->c as $c) {
                    $index = isset($c['r']) ? self::columnIndex((string) $c['r']) : $next;
                    $type = (string) ($c['t'] ?? 'n');
                    $value = match ($type) {
                        's' => $shared[(int) $c->v] ?? '',
                        'inlineStr' => self::text($c->is),
                        'b' => ((string) $c->v) === '1' ? '1' : '0',
                        default => (string) $c->v,
                    };
                    $values[$index] = $value;
                    $next = $index + 1;
                }
                if ($values === []) {
                    $rows[] = [];

                    continue;
                }
                $line = array_fill(0, max(array_keys($values)) + 1, '');
                foreach ($values as $i => $v) {
                    $line[$i] = $v;
                }
                $rows[] = $line;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /** Excel stores dates as a number of days since 1899-12-30. */
    public static function excelDate(string $value): ?string
    {
        if (! is_numeric($value) || (float) $value < 1 || (float) $value > 2958465) {
            return null;
        }

        return (new \DateTimeImmutable('1899-12-30'))->modify('+'.(int) floor((float) $value).' days')->format('Y-m-d');
    }

    private static function firstSheet(ZipArchive $zip): string
    {
        $workbook = self::entry($zip, 'xl/workbook.xml');
        $rels = self::entry($zip, 'xl/_rels/workbook.xml.rels');
        if ($workbook !== null && $rels !== null) {
            $wb = self::load($workbook);
            $first = $wb->sheets->sheet[0] ?? null;
            $rid = $first ? (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] : null;
            foreach (self::load($rels)->Relationship as $rel) {
                if ($rid && (string) $rel['Id'] === $rid) {
                    $target = ltrim((string) $rel['Target'], '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function entry(ZipArchive $zip, string $name): ?string
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return null;
        }
        if ($stat['size'] > self::MAX_XML_BYTES) {
            throw new RuntimeException(__('The Excel file is too large.'));
        }

        return $zip->getFromName($name) ?: null;
    }

    private static function load(string $xml): \SimpleXMLElement
    {
        $element = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if ($element === false) {
            throw new RuntimeException(__('The file is not a valid Excel (.xlsx) workbook.'));
        }

        return $element;
    }

    /** Text of a shared/inline string, including rich-text runs. */
    private static function text(?\SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }
        if (isset($node->t)) {
            return (string) $node->t;
        }
        $text = '';
        foreach ($node->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    private static function columnIndex(string $ref): int
    {
        $letters = preg_replace('/\d+/', '', strtoupper($ref));
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
