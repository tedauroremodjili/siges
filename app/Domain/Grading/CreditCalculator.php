<?php

namespace App\Domain\Grading;

/**
 * Higher-education rules (LMD / ECTS), pure and without database access.
 *
 *  - A teaching unit (UE) groups subjects (EC); its average is the average of
 *    its subjects weighted by their coefficients.
 *  - The UE is acquired (validated) when its average reaches its pass mark and
 *    no subject is below the eliminatory mark; its credits are then earned.
 *  - With compensation, a failed UE is acquired by compensation when the
 *    general average of the period reaches the pass mark (and no eliminatory
 *    mark applies).
 *  - A UE without any mark yet is "incomplete" and earns nothing.
 */
final class CreditCalculator
{
    public const VALIDATED = 'validated';
    public const COMPENSATED = 'compensated';
    public const FAILED = 'failed';
    public const INCOMPLETE = 'incomplete';

    public function __construct(
        private readonly float $passMark,
        private readonly bool $compensation = true,
        private readonly int $decimals = 2,
    ) {}

    /**
     * @param  array<int,array{credits:float,pass_mark:?float,eliminatory_mark:?float,subjects:array<int,float>}>  $units  unit id => definition (subjects: subject id => coefficient)
     * @param  array<int,?float>  $subjectAverages  subject id => average
     * @return array{units:array<int,array{average:?float,result:string,credits:float,credits_earned:float,eliminated:bool}>, credits_earned:float, credits_total:float, all_acquired:bool}
     */
    public function evaluate(array $units, array $subjectAverages, ?float $generalAverage): array
    {
        $results = [];
        $earned = 0.0;
        $total = 0.0;
        $all = true;

        foreach ($units as $unitId => $unit) {
            $credits = (float) $unit['credits'];
            $passMark = $unit['pass_mark'] ?? $this->passMark;
            $points = 0.0;
            $coefficients = 0.0;
            $eliminated = false;
            foreach ($unit['subjects'] as $subjectId => $coefficient) {
                $average = $subjectAverages[$subjectId] ?? null;
                if ($average === null || $coefficient <= 0) {
                    continue;
                }
                $points += $average * $coefficient;
                $coefficients += $coefficient;
                if ($unit['eliminatory_mark'] !== null && $average < $unit['eliminatory_mark']) {
                    $eliminated = true;
                }
            }
            $average = $coefficients > 0 ? round($points / $coefficients, $this->decimals) : null;

            $result = match (true) {
                $average === null => self::INCOMPLETE,
                ! $eliminated && $average >= $passMark => self::VALIDATED,
                ! $eliminated && $this->compensation && $generalAverage !== null && $generalAverage >= $this->passMark => self::COMPENSATED,
                default => self::FAILED,
            };
            $unitEarned = in_array($result, [self::VALIDATED, self::COMPENSATED], true) ? $credits : 0.0;

            $results[$unitId] = [
                'average' => $average, 'result' => $result, 'credits' => $credits,
                'credits_earned' => $unitEarned, 'eliminated' => $eliminated,
            ];
            $earned += $unitEarned;
            $total += $credits;
            $all = $all && $unitEarned > 0;
        }

        return ['units' => $results, 'credits_earned' => $earned, 'credits_total' => $total, 'all_acquired' => $all && $units !== []];
    }
}
