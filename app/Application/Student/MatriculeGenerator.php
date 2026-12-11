<?php

namespace App\Application\Student;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\MatriculeSequence;
use App\Domain\Student\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generates unique permanent and annual matricules from configurable formats.
 * Tokens:
 *   {CODE}      school acronym (letters only, 4 max), e.g. GSS
 *   {INITIALS}  first letter of the last name + first letter of the first name, e.g. LA
 *   {YEAR}      first year (2026)       {YY} its last two digits (26)
 *   {YEAR_NAME} 2026-2027
 *   {SEQ:n}     zero-padded counter     {RAND:n} n random digits
 * Counters are row-locked (SELECT ... FOR UPDATE) so concurrent enrolments never collide;
 * random parts are redrawn until the matricule is unique within the school.
 */
class MatriculeGenerator
{
    private const MAX_RANDOM_ATTEMPTS = 50;

    public function permanent(School $school, AcademicYear $year, string $lastName = '', string $firstName = ''): string
    {
        $format = $school->setting('permanent_matricule_format');

        return $this->generate($school, $year, $format, 'P', self::initials($lastName, $firstName),
            fn (string $m) => Student::withoutGlobalScopes()->where('school_id', $school->id)->where('matricule', $m)->exists());
    }

    public function annual(School $school, AcademicYear $year, string $lastName = '', string $firstName = ''): string
    {
        $format = $school->setting('annual_matricule_format');

        return $this->generate($school, $year, $format, 'A', self::initials($lastName, $firstName),
            fn (string $m) => Enrollment::withoutGlobalScopes()->where('school_id', $school->id)->where('annual_matricule', $m)->exists());
    }

    public static function render(string $format, School $school, AcademicYear $year, int $seq, string $initials = 'XX'): string
    {
        $out = strtr($format, [
            '{CODE}' => self::schoolCode($school),
            '{INITIALS}' => $initials,
            '{YEAR}' => $year->startYear(),
            '{YY}' => substr((string) $year->startYear(), -2),
            '{YEAR_NAME}' => $year->name,
        ]);

        $out = preg_replace_callback('/\{RAND(?::(\d+))?\}/', fn ($m) => self::randomDigits((int) ($m[1] ?? 4)), $out);

        return preg_replace_callback('/\{SEQ(?::(\d+))?\}/', fn ($m) => str_pad((string) $seq, (int) ($m[1] ?? 4), '0', STR_PAD_LEFT), $out);
    }

    /** School acronym: letters only, upper case, 4 letters at most. */
    public static function schoolCode(School $school): string
    {
        $letters = preg_replace('/[^A-Z]/', '', Str::upper(Str::ascii((string) $school->code)));

        return substr($letters, 0, 4) ?: 'SCH';
    }

    /** First letter of the last name followed by the first letter of the first name (accents removed). */
    public static function initials(string $lastName, string $firstName): string
    {
        $first = fn (string $s) => substr(preg_replace('/[^A-Z]/', '', Str::upper(Str::ascii($s))), 0, 1) ?: 'X';

        return $first($lastName).$first($firstName);
    }

    private static function randomDigits(int $length): string
    {
        $out = '';
        for ($i = 0; $i < max(1, $length); $i++) {
            $out .= random_int(0, 9);
        }

        return $out;
    }

    private function generate(School $school, AcademicYear $year, string $format, string $kind, string $initials, callable $exists): string
    {
        // Random-only formats need no counter: draw until the value is free.
        if (! preg_match('/\{SEQ(?::\d+)?\}/', $format)) {
            for ($i = 0; $i < self::MAX_RANDOM_ATTEMPTS; $i++) {
                $candidate = self::render($format, $school, $year, 0, $initials);
                if (! $exists($candidate)) {
                    return $candidate;
                }
            }
            throw new RuntimeException("Could not generate a unique matricule for format [$format]: add more {RAND} digits.");
        }

        $scope = $kind.':'.self::render(preg_replace('/\{(SEQ|RAND)(?::\d+)?\}/', '#', $format), $school, $year, 0, $initials);

        return DB::transaction(function () use ($school, $year, $format, $scope, $initials, $exists) {
            MatriculeSequence::withoutGlobalScopes()->insertOrIgnore([
                'school_id' => $school->id, 'scope' => $scope, 'last_value' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $sequence = MatriculeSequence::withoutGlobalScopes()
                ->where('school_id', $school->id)->where('scope', $scope)->lockForUpdate()->first();

            $value = $sequence->last_value;
            do {
                $value++;
                $candidate = self::render($format, $school, $year, $value, $initials);
            } while ($exists($candidate));

            $sequence->update(['last_value' => $value]);

            return $candidate;
        });
    }
}
