<?php

namespace App\Domain\Grading;

use App\Domain\Assessment\Enums\GradeStatus;

/**
 * Pure grading engine (no database access).
 *
 * Three distinct notions are kept apart on purpose:
 *  1. assessment coefficient  -> weight of an assessment inside its category
 *  2. category weight (%)     -> weight of a category inside the subject average (from the workflow)
 *  3. subject coefficient     -> weight of a subject inside the general average
 */
final class AverageCalculator
{
    public function __construct(
        private readonly float $scale = 20.0,
        private readonly string $absenceRule = 'exclude', // exclude | zero
        private readonly int $decimals = 2,
    ) {}

    /**
     * Normalise a grade to the school scale, or null when it must not count.
     */
    public function normalise(?float $mark, GradeStatus $status, float $maxMark): ?float
    {
        return match ($status) {
            GradeStatus::Present => ($mark === null || $maxMark <= 0) ? null : $mark / $maxMark * $this->scale,
            GradeStatus::Absent, GradeStatus::AbsentUnjustified => $this->absenceRule === 'zero' ? 0.0 : null,
            GradeStatus::AbsentJustified, GradeStatus::Exempt, GradeStatus::Pending => null,
        };
    }

    /**
     * Subject average for one student.
     *
     * @param  array<int,array{category_id:int,coefficient:float,max_mark:float,mark:?float,status:GradeStatus}>  $grades
     * @param  array<int,float>  $categoryWeights  category_id => weight (%), from the resolved workflow
     * @return array{average:?float, categories:array<int,?float>}
     */
    public function subjectAverage(array $grades, array $categoryWeights): array
    {
        $sums = [];
        foreach ($grades as $g) {
            $cat = $g['category_id'];
            if (! array_key_exists($cat, $categoryWeights)) {
                continue; // category not part of this workflow
            }
            $value = $this->normalise($g['mark'], $g['status'], (float) $g['max_mark']);
            if ($value === null || $g['coefficient'] <= 0) {
                continue;
            }
            $sums[$cat]['points'] = ($sums[$cat]['points'] ?? 0) + $value * $g['coefficient'];
            $sums[$cat]['coef'] = ($sums[$cat]['coef'] ?? 0) + $g['coefficient'];
        }

        $categories = [];
        $weighted = 0.0;
        $weightTotal = 0.0;
        foreach ($categoryWeights as $cat => $weight) {
            $avg = isset($sums[$cat]) ? $sums[$cat]['points'] / $sums[$cat]['coef'] : null;
            $categories[$cat] = $avg === null ? null : round($avg, $this->decimals);
            if ($avg !== null && $weight > 0) {
                $weighted += $avg * $weight;
                $weightTotal += $weight;
            }
        }

        // Weights are renormalised over the categories that actually have marks.
        $average = $weightTotal > 0 ? round($weighted / $weightTotal, $this->decimals) : null;

        return ['average' => $average, 'categories' => $categories];
    }

    /**
     * General average weighted by subject coefficients.
     *
     * @param  array<int,array{average:?float,coefficient:float}>  $subjects
     * @return array{average:?float, points:float, coefficients:float}
     */
    public function generalAverage(array $subjects): array
    {
        $points = 0.0;
        $coef = 0.0;
        foreach ($subjects as $s) {
            if ($s['average'] === null || $s['coefficient'] <= 0) {
                continue;
            }
            $points += $s['average'] * $s['coefficient'];
            $coef += $s['coefficient'];
        }

        return [
            'average' => $coef > 0 ? round($points / $coef, $this->decimals) : null,
            'points' => round($points, $this->decimals),
            'coefficients' => $coef,
        ];
    }

    /**
     * Rank values descending. Nulls are not ranked.
     *
     * @param  array<int|string,?float>  $values
     * @param  string  $method  competition (1,2,2,4) | dense (1,2,2,3)
     * @return array<int|string,int|null>
     */
    public static function rank(array $values, string $method = 'competition'): array
    {
        $ranked = array_filter($values, fn ($v) => $v !== null);
        arsort($ranked);

        $ranks = array_fill_keys(array_keys($values), null);
        $position = 0;
        $dense = 0;
        $previous = null;
        $currentRank = 0;
        foreach ($ranked as $key => $value) {
            $position++;
            if ($previous === null || abs($value - $previous) > 1e-9) {
                $dense++;
                $currentRank = $method === 'dense' ? $dense : $position;
            }
            $ranks[$key] = $currentRank;
            $previous = $value;
        }

        return $ranks;
    }

    /**
     * Class statistics.
     *
     * @param  array<int|string,?float>  $averages
     */
    public function statistics(array $averages, float $passMark): array
    {
        $values = array_values(array_filter($averages, fn ($v) => $v !== null));
        $n = count($values);

        return [
            'size' => count($averages),
            'graded' => $n,
            'class_average' => $n ? round(array_sum($values) / $n, $this->decimals) : null,
            'best' => $n ? max($values) : null,
            'lowest' => $n ? min($values) : null,
            'passed' => count(array_filter($values, fn ($v) => $v >= $passMark)),
            'pass_rate' => $n ? round(count(array_filter($values, fn ($v) => $v >= $passMark)) / $n * 100, 1) : null,
        ];
    }
}
