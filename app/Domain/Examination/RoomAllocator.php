<?php

namespace App\Domain\Examination;

use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Pure exam-room allocation algorithm. Deterministic for a given seed, so a
 * stored seed reproduces the exact same allocation.
 *
 * Methods:
 *  - balanced : students of different classes are spread evenly through every room,
 *               and rooms are filled in proportion to their capacity (default)
 *  - random   : full random shuffle, rooms filled in proportion to capacity
 *  - by_class : students kept grouped by class, rooms filled one after another
 *  - custom   : same starting point as balanced, then adjusted manually
 */
final class RoomAllocator
{
    public const METHODS = ['balanced', 'random', 'by_class', 'custom'];

    /**
     * @param  list<array{id:int,class_id:int,name?:string}>  $students
     * @param  list<array{id:int,capacity:int}>  $rooms
     * @return array<int,list<int>> room id => ordered student ids (seat order)
     */
    public function allocate(array $students, array $rooms, string $method, int $seed): array
    {
        $total = count($students);
        $capacity = array_sum(array_column($rooms, 'capacity'));

        if ($rooms === []) {
            throw new BusinessRuleViolation(__('No exam room has been selected.'));
        }
        if ($total > $capacity) {
            throw new BusinessRuleViolation(__('Insufficient room capacity: :students students for :capacity seats (:missing missing).', [
                'students' => $total, 'capacity' => $capacity, 'missing' => $total - $capacity,
            ]));
        }

        $random = new Randomizer(new Mt19937($seed));
        $targets = $this->targets($total, $rooms);

        $ordered = match ($method) {
            'random' => $random->shuffleArray($students),
            'by_class' => $this->groupedByClass($students),
            default => $students, // balanced / custom: see balanced()
        };

        $result = array_fill_keys(array_column($rooms, 'id'), []);

        if ($method === 'by_class') {
            // Sequential fill keeps classes together.
            $i = 0;
            foreach ($targets as $roomId => $target) {
                for ($k = 0; $k < $target; $k++) {
                    $result[$roomId][] = $ordered[$i++]['id'];
                }
            }

            return $result;
        }

        if ($method !== 'random') {
            return $this->balanced($students, $targets, $random);
        }

        // Deal the (well mixed) stream to the room with the largest relative deficit,
        // so each room receives a proportional mix of every class.
        foreach ($ordered as $student) {
            $best = null;
            $bestRatio = -1.0;
            foreach ($targets as $roomId => $target) {
                $assigned = count($result[$roomId]);
                if ($assigned >= $target) {
                    continue;
                }
                $ratio = ($target - $assigned) / $target;
                if ($ratio > $bestRatio + 1e-12) {
                    $bestRatio = $ratio;
                    $best = $roomId;
                }
            }
            $result[$best][] = $student['id'];
        }

        return $result;
    }

    /**
     * Seats per room proportional to capacity (largest remainder), never above capacity.
     *
     * @return array<int,int>
     */
    public function targets(int $total, array $rooms): array
    {
        $capacity = array_sum(array_column($rooms, 'capacity'));
        $targets = [];
        $remainders = [];
        foreach ($rooms as $room) {
            $exact = $capacity > 0 ? $total * $room['capacity'] / $capacity : 0;
            $targets[$room['id']] = (int) floor($exact);
            $remainders[$room['id']] = $exact - floor($exact);
        }
        $left = $total - array_sum($targets);
        arsort($remainders);
        $caps = array_column($rooms, 'capacity', 'id');
        while ($left > 0) {
            foreach (array_keys($remainders) as $roomId) {
                if ($left === 0) {
                    break;
                }
                if ($targets[$roomId] < $caps[$roomId]) {
                    $targets[$roomId]++;
                    $left--;
                }
            }
        }

        return $targets;
    }

    /**
     * Every class is split across the rooms in proportion to the room targets
     * (largest remainder, bounded by the seats still free), then each room's seat
     * order interleaves the classes so that neighbours belong to different classes.
     *
     * @param  array<int,int>  $targets
     * @return array<int,list<int>>
     */
    private function balanced(array $students, array $targets, Randomizer $random): array
    {
        $byClass = [];
        foreach ($students as $s) {
            $byClass[$s['class_id']][] = $s;
        }
        ksort($byClass);

        $free = $targets;
        $left = count($students);
        $rooms = array_fill_keys(array_keys($targets), []);

        foreach ($byClass as $group) {
            $group = $random->shuffleArray($group);
            $n = count($group);
            $quota = [];
            $remainders = [];
            foreach ($free as $roomId => $seats) {
                $exact = $left > 0 ? $n * $seats / $left : 0;
                $quota[$roomId] = min((int) floor($exact + 1e-9), $seats);
                $remainders[$roomId] = $exact - $quota[$roomId];
            }
            $missing = $n - array_sum($quota);
            arsort($remainders);
            while ($missing > 0) {
                foreach (array_keys($remainders) as $roomId) {
                    if ($missing > 0 && $quota[$roomId] < $free[$roomId]) {
                        $quota[$roomId]++;
                        $missing--;
                    }
                }
            }
            $offset = 0;
            foreach ($quota as $roomId => $q) {
                array_push($rooms[$roomId], ...array_slice($group, $offset, $q));
                $offset += $q;
                $free[$roomId] -= $q;
            }
            $left -= $n;
        }

        $result = [];
        foreach ($rooms as $roomId => $roomStudents) {
            $result[$roomId] = array_column($this->interleaved($roomStudents, $random), 'id');
        }

        return $result;
    }

    /**
     * Incremental placement: seats newcomers in an existing plan without moving anyone
     * already seated. Each newcomer goes to the room with free seats where his class is
     * the least represented (relative to the room size), then the least filled room.
     *
     * @param  array<int,list<array{id:int,class_id:int}>>  $plan  room id => seated students
     * @param  list<array{id:int,class_id:int}>  $newcomers
     * @param  array<int,int>  $capacities  room id => capacity
     * @return array{plan: array<int,list<array{id:int,class_id:int}>>, unseated: list<int>, touched: list<int>}
     */
    public function place(array $plan, array $newcomers, array $capacities): array
    {
        foreach (array_keys($capacities) as $roomId) {
            $plan[$roomId] ??= [];
        }
        $unseated = [];
        $touched = [];
        usort($newcomers, fn ($a, $b) => [$a['class_id'], $a['id']] <=> [$b['class_id'], $b['id']]);

        foreach ($newcomers as $student) {
            $best = null;
            $bestScore = null;
            foreach ($capacities as $roomId => $capacity) {
                $count = count($plan[$roomId]);
                if ($capacity <= 0 || $count >= $capacity) {
                    continue;
                }
                $same = count(array_filter($plan[$roomId], fn ($s) => $s['class_id'] === $student['class_id']));
                $score = [($same + 1) / $capacity, ($count + 1) / $capacity, $roomId];
                if ($bestScore === null || $score < $bestScore) {
                    $bestScore = $score;
                    $best = $roomId;
                }
            }
            if ($best === null) {
                $unseated[] = $student['id'];

                continue;
            }
            $plan[$best][] = $student;
            $touched[$best] = true;
        }

        return ['plan' => $plan, 'unseated' => $unseated, 'touched' => array_keys($touched)];
    }

    /**
     * Moves students between rooms so that each one sits in the best room available to
     * him, by levels (lower is better: 0 = fresh room … $forbidden = not allowed).
     * Students are moved along chains of exchanges (augmenting paths), so a solution is
     * found whenever one exists, even when every room is full. A move never makes another
     * student's level worse. Levels are fixed from the worst up: first nobody above
     * $forbidden - 1, then every softer level in turn.
     *
     * @param  array<int,list<int>>  $plan  room id => student ids
     * @param  array<int,array<int,int>>  $level  student id => [room id => level]
     * @param  array<int,int>  $capacities  room id => seats
     * @return array{plan: array<int,list<int>>, level: array<int,int>} level reached by each student
     */
    public function improve(array $plan, array $level, array $capacities, int $forbidden): array
    {
        $roomOf = [];
        foreach ($plan as $roomId => $students) {
            foreach ($students as $s) {
                $roomOf[$s] = $roomId;
            }
        }
        $count = array_map('count', $plan);
        $rooms = array_keys($plan);
        $lv = fn (int $s, int $r) => $level[$s][$r] ?? 0;

        for ($target = $forbidden - 1; $target >= 0; $target--) {
            // The students in the most constrained situation go first.
            $bad = array_keys(array_filter($roomOf, fn ($r, $s) => $lv($s, $r) > $target, ARRAY_FILTER_USE_BOTH));
            usort($bad, fn ($a, $b) => count(array_filter($rooms, fn ($r) => $lv($a, $r) <= $target)) <=> count(array_filter($rooms, fn ($r) => $lv($b, $r) <= $target)));

            foreach ($bad as $s) {
                if ($lv($s, $roomOf[$s]) <= $target) {
                    continue; // already fixed by an earlier chain
                }
                // Breadth-first search over rooms: who can make room for whom.
                $from = $roomOf[$s];
                $parent = [];
                $queue = [];
                foreach ($rooms as $r) {
                    if ($r !== $from && $lv($s, $r) <= $target) {
                        $parent[$r] = [$s, $from];
                        $queue[] = $r;
                    }
                }
                $end = null;
                for ($q = 0; $q < count($queue); $q++) {
                    $r = $queue[$q];
                    // $s leaving frees a seat in his own room: a chain may end there.
                    if ($count[$r] - ($r === $from ? 1 : 0) < ($capacities[$r] ?? 0)) {
                        $end = $r;
                        break;
                    }
                    foreach ($plan[$r] as $t) {
                        if ($t === $s) {
                            continue;
                        }
                        foreach ($rooms as $r2) {
                            if ($r2 !== $r && ! isset($parent[$r2]) && $lv($t, $r2) <= max($lv($t, $r), $target) && $lv($t, $r2) <= $lv($t, $r)) {
                                $parent[$r2] = [$t, $r];
                                $queue[] = $r2;
                            }
                        }
                    }
                }
                if ($end === null) {
                    continue;
                }
                // Apply the chain backwards: each student moves into the next room.
                for ($r = $end; ; ) {
                    [$student, $origin] = $parent[$r];
                    $plan[$origin] = array_values(array_diff($plan[$origin], [$student]));
                    $plan[$r][] = $student;
                    $count[$origin]--;
                    $count[$r]++;
                    $roomOf[$student] = $r;
                    if ($student === $s) {
                        break;
                    }
                    $r = $origin;
                }
            }
        }

        $reached = [];
        foreach ($roomOf as $s => $r) {
            $reached[$s] = $lv($s, $r);
        }

        return ['plan' => $plan, 'level' => $reached];
    }

    /**
     * Rotation of rooms over an evaluation: a student never sits more than $limit times
     * in the same room. Students who would exceed it change places with a student of
     * another room (same class first, to keep the mix), or move to a room with a free seat.
     *
     * @param  array<int,list<int>>  $plan  room id => student ids (seat order)
     * @param  array<int,int>  $roomKey  room id => physical room (classroom id)
     * @param  array<int,array<int,int>>  $history  student id => [classroom id => times already seated there]
     * @param  array<int,int>  $classOf  student id => class id
     * @param  array<int,int>  $capacities  room id => seats
     * @return array{plan: array<int,list<int>>, violations: list<int>}
     */
    public function rotate(array $plan, array $roomKey, array $history, array $classOf, array $capacities, int $limit = 2): array
    {
        $allowed = fn (int $student, int $roomId) => ($history[$student][$roomKey[$roomId]] ?? 0) < $limit;
        $violations = [];

        foreach (array_keys($plan) as $roomId) {
            foreach ($plan[$roomId] as $pos => $student) {
                if ($allowed($student, $roomId)) {
                    continue;
                }
                $done = false;
                // 1. Swap with someone of another room, same class first.
                $best = null;
                foreach ($plan as $otherRoom => $students) {
                    if ($otherRoom === $roomId || ! $allowed($student, $otherRoom)) {
                        continue;
                    }
                    foreach ($students as $otherPos => $other) {
                        if (! $allowed($other, $roomId)) {
                            continue;
                        }
                        $sameClass = ($classOf[$other] ?? 0) === ($classOf[$student] ?? -1);
                        if (! $best || ($sameClass && ! $best[2])) {
                            $best = [$otherRoom, $otherPos, $sameClass];
                        }
                        if ($sameClass) {
                            break 2;
                        }
                    }
                }
                if ($best) {
                    [$otherRoom, $otherPos] = $best;
                    $plan[$roomId][$pos] = $plan[$otherRoom][$otherPos];
                    $plan[$otherRoom][$otherPos] = $student;
                    $done = true;
                }
                // 2. Or move to a room with a free seat.
                if (! $done) {
                    foreach ($plan as $otherRoom => $students) {
                        if ($otherRoom !== $roomId && $allowed($student, $otherRoom) && count($students) < ($capacities[$otherRoom] ?? 0)) {
                            $plan[$otherRoom][] = $student;
                            $plan[$roomId][$pos] = null;
                            $done = true;
                            break;
                        }
                    }
                }
                if (! $done) {
                    $violations[] = $student;
                }
            }
            $plan[$roomId] = array_values(array_filter($plan[$roomId], fn ($s) => $s !== null));
        }

        return ['plan' => $plan, 'violations' => $violations];
    }

    /**
     * Seat order of a room: classes spread evenly so that neighbours belong to
     * different classes. Deterministic (keeps the current order inside a class).
     *
     * @param  list<array{id:int,class_id:int}>  $students
     * @return list<int> student ids in seat order
     */
    public function seatOrder(array $students): array
    {
        return array_column($this->interleaved($students, null), 'id');
    }

    /** Shuffle inside each class (when a randomizer is given), then spread every class uniformly along the list. */
    private function interleaved(array $students, ?Randomizer $random): array
    {
        $byClass = [];
        foreach ($students as $s) {
            $byClass[$s['class_id']][] = $s;
        }
        ksort($byClass);

        $keyed = [];
        $offset = 0;
        foreach ($byClass as $classId => $group) {
            $group = $random ? $random->shuffleArray($group) : $group;
            $n = count($group);
            $offset++;
            foreach ($group as $i => $s) {
                // position in [0,1) + tiny class offset to break ties deterministically
                $keyed[] = ['key' => ($i + 0.5) / $n + $offset * 1e-9, 'student' => $s];
            }
        }
        usort($keyed, fn ($a, $b) => $a['key'] <=> $b['key']);

        return array_column($keyed, 'student');
    }

    private function groupedByClass(array $students): array
    {
        usort($students, fn ($a, $b) => [$a['class_id'], $a['name'] ?? '', $a['id']] <=> [$b['class_id'], $b['name'] ?? '', $b['id']]);

        return $students;
    }
}
