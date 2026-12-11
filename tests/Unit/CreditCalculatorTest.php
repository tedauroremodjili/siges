<?php

namespace Tests\Unit;

use App\Domain\Grading\CreditCalculator;
use PHPUnit\Framework\TestCase;

class CreditCalculatorTest extends TestCase
{
    private function units(): array
    {
        return [
            1 => ['credits' => 6, 'pass_mark' => null, 'eliminatory_mark' => null, 'subjects' => [10 => 2, 11 => 1]],
            2 => ['credits' => 4, 'pass_mark' => null, 'eliminatory_mark' => 5, 'subjects' => [12 => 1, 13 => 1]],
            3 => ['credits' => 2, 'pass_mark' => 12, 'eliminatory_mark' => null, 'subjects' => [14 => 1]],
        ];
    }

    public function test_unit_average_is_weighted_by_subject_coefficients_and_credits_are_earned(): void
    {
        $r = (new CreditCalculator(10, compensation: false))->evaluate($this->units(), [10 => 12, 11 => 9, 12 => 14, 13 => 11, 14 => 13], 12.0);

        $this->assertSame(11.0, $r['units'][1]['average']); // (12*2 + 9) / 3
        $this->assertSame('validated', $r['units'][1]['result']);
        $this->assertSame('validated', $r['units'][2]['result']);
        $this->assertSame('validated', $r['units'][3]['result']); // own pass mark 12
        $this->assertSame(12.0, $r['credits_earned']);
        $this->assertSame(12.0, $r['credits_total']);
        $this->assertTrue($r['all_acquired']);
    }

    public function test_compensation_and_eliminatory_marks(): void
    {
        $averages = [10 => 9, 11 => 8, 12 => 16, 13 => 4, 14 => 11];
        $without = (new CreditCalculator(10, compensation: false))->evaluate($this->units(), $averages, 10.5);
        $this->assertSame('failed', $without['units'][1]['result']);
        $this->assertSame(0.0, $without['credits_earned']);

        $with = (new CreditCalculator(10, compensation: true))->evaluate($this->units(), $averages, 10.5);
        $this->assertSame('compensated', $with['units'][1]['result']);
        // UE2 average 10 but one subject below the eliminatory mark 5: never acquired, not even by compensation
        $this->assertSame(10.0, $with['units'][2]['average']);
        $this->assertTrue($with['units'][2]['eliminated']);
        $this->assertSame('failed', $with['units'][2]['result']);
        $this->assertSame('compensated', $with['units'][3]['result']);
        $this->assertSame(8.0, $with['credits_earned']);
        $this->assertFalse($with['all_acquired']);

        $noGeneral = (new CreditCalculator(10, compensation: true))->evaluate($this->units(), $averages, 9.0);
        $this->assertSame('failed', $noGeneral['units'][1]['result']);
    }

    public function test_unit_without_marks_is_incomplete(): void
    {
        $r = (new CreditCalculator(10))->evaluate($this->units(), [10 => null, 11 => null], 15.0);
        $this->assertSame('incomplete', $r['units'][1]['result']);
        $this->assertSame(0.0, $r['credits_earned']);
    }
}
