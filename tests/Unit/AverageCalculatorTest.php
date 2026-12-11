<?php

namespace Tests\Unit;

use App\Domain\Assessment\Enums\GradeStatus;
use App\Domain\Assessment\Models\Grade;
use App\Domain\Grading\AverageCalculator;
use PHPUnit\Framework\TestCase;

class AverageCalculatorTest extends TestCase
{
    private function g(int $cat, ?float $mark, float $max = 20, float $coef = 1, GradeStatus $status = GradeStatus::Present): array
    {
        return ['category_id' => $cat, 'coefficient' => $coef, 'max_mark' => $max, 'mark' => $mark, 'status' => $status];
    }

    public function test_percentage_conversion_keeps_original_mark(): void
    {
        $this->assertSame(75.0, Grade::toPercentage(15, 20));
        $this->assertNull(Grade::toPercentage(null, 20));
    }

    public function test_category_weighted_average_matches_the_specification_formula(): void
    {
        // Homework 20 %, Assessment 30 %, Examination 50 %
        $calc = new AverageCalculator(20);
        $result = $calc->subjectAverage([
            $this->g(1, 8, 10),  // homework 16/20
            $this->g(2, 12),     // assessment 12
            $this->g(3, 14),     // exam 14
        ], [1 => 20, 2 => 30, 3 => 50]);

        // 16*0.2 + 12*0.3 + 14*0.5 = 3.2 + 3.6 + 7 = 13.8
        $this->assertSame(13.8, $result['average']);
        $this->assertSame([1 => 16.0, 2 => 12.0, 3 => 14.0], $result['categories']);
    }

    public function test_assessment_coefficients_weight_inside_a_category(): void
    {
        $calc = new AverageCalculator(20);
        $r = $calc->subjectAverage([$this->g(1, 10, 20, 1), $this->g(1, 16, 20, 2)], [1 => 100]);
        $this->assertSame(14.0, $r['average']); // (10 + 32) / 3
    }

    public function test_missing_category_weights_are_renormalised(): void
    {
        $calc = new AverageCalculator(20);
        $r = $calc->subjectAverage([$this->g(2, 10), $this->g(3, 16)], [1 => 20, 2 => 30, 3 => 50]);
        // (10*30 + 16*50) / 80 = 13.75
        $this->assertSame(13.75, $r['average']);
        $this->assertNull($r['categories'][1]);
    }

    public function test_absence_is_not_zero_unless_the_school_rule_says_so(): void
    {
        $grades = [$this->g(1, 12), $this->g(1, null, 20, 1, GradeStatus::AbsentUnjustified)];

        $this->assertSame(12.0, (new AverageCalculator(20, 'exclude'))->subjectAverage($grades, [1 => 100])['average']);
        $this->assertSame(6.0, (new AverageCalculator(20, 'zero'))->subjectAverage($grades, [1 => 100])['average']);

        $justified = [$this->g(1, 12), $this->g(1, null, 20, 1, GradeStatus::AbsentJustified), $this->g(1, null, 20, 1, GradeStatus::Exempt)];
        $this->assertSame(12.0, (new AverageCalculator(20, 'zero'))->subjectAverage($justified, [1 => 100])['average']);
    }

    public function test_general_average_uses_subject_coefficients(): void
    {
        $calc = new AverageCalculator(20);
        $r = $calc->generalAverage([
            ['average' => 15.0, 'coefficient' => 4],
            ['average' => 10.0, 'coefficient' => 1],
            ['average' => null, 'coefficient' => 3],
        ]);
        $this->assertSame(14.0, $r['average']);
        $this->assertSame(5.0, $r['coefficients']);
    }

    public function test_ranking_methods(): void
    {
        $values = ['a' => 15.0, 'b' => 12.0, 'c' => 15.0, 'd' => 10.0, 'e' => null];
        $this->assertSame(['a' => 1, 'b' => 3, 'c' => 1, 'd' => 4, 'e' => null], AverageCalculator::rank($values));
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 1, 'd' => 3, 'e' => null], AverageCalculator::rank($values, 'dense'));
    }

    public function test_statistics(): void
    {
        $s = (new AverageCalculator(20))->statistics([1 => 12.0, 2 => 8.0, 3 => 16.0, 4 => null], 10);
        $this->assertSame(12.0, $s['class_average']);
        $this->assertSame(16.0, $s['best']);
        $this->assertSame(8.0, $s['lowest']);
        $this->assertSame(66.7, $s['pass_rate']);
    }
}
