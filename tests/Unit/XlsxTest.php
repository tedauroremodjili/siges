<?php

namespace Tests\Unit;

use App\Infrastructure\Spreadsheet\XlsxReader;
use App\Infrastructure\Spreadsheet\XlsxWriter;
use Tests\TestCase;

class XlsxTest extends TestCase
{
    public function test_written_workbook_reads_back_identically(): void
    {
        $rows = [['Élodie', 'NGO <&> "test"', 12.5, 3], ['Jean', '', null, 0], ['Zoé', "ligne\nsuivante", 1e3, -2]];
        $bytes = XlsxWriter::build('Élèves', ['name', 'note', 'average', 'rank'], $rows);
        $this->assertStringStartsWith("PK", $bytes);

        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($path, $bytes);
        $read = XlsxReader::rows($path);
        @unlink($path);

        $this->assertSame(['name', 'note', 'average', 'rank'], $read[0]);
        $this->assertSame(['Élodie', 'NGO <&> "test"', '12.5', '3'], $read[1]);
        $this->assertSame(['Jean', '', '', '0'], $read[2]);
        $this->assertSame("ligne\nsuivante", $read[3][1]);
        $this->assertSame('1000', $read[3][2]);
    }

    public function test_columns_beyond_z_and_excel_dates(): void
    {
        $this->assertSame('A', XlsxWriter::col(1));
        $this->assertSame('Z', XlsxWriter::col(26));
        $this->assertSame('AA', XlsxWriter::col(27));
        $this->assertSame('2012-03-12', XlsxReader::excelDate('40980'));
        $this->assertNull(XlsxReader::excelDate('12/03/2012'));
    }
}
