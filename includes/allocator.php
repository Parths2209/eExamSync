<?php
declare(strict_types=1);

/**
 * Seat allocation. Pure function: no database access, so it can be tested alone.
 *
 * Students are grouped by department + semester (they write the same paper).
 * Seats are filled room by room, row by row. For every seat the allocator picks
 * a group that differs from the student on the left and the student in front,
 * so classmates writing the same paper are not placed next to each other.
 * When only one group is left that is no longer possible; those pairs are
 * counted in 'conflicts' so the coordinator knows.
 *
 * @param array<string, list<array{id:int, roll_no:string, subject_id:int}>> $groups
 *        students keyed by group key (e.g. "3-5" for department 3, semester 5)
 * @param list<array{id:int, seat_rows:int, seat_cols:int}> $rooms rooms in fill order
 * @param bool $alternateColumns use only columns 1,3,5,... (leaves a gap between students)
 * @return array{placements: list<array{student_id:int, subject_id:int, classroom_id:int, seat_row:int, seat_col:int}>,
 *               unplaced: int, capacity: int, conflicts: int}
 */
function allocate_seating(array $groups, array $rooms, bool $alternateColumns = false): array
{
    // Sort each group by roll number and drop empty groups.
    $queues = [];
    $total  = 0;
    foreach ($groups as $key => $students) {
        if (!$students) {
            continue;
        }
        usort($students, fn(array $a, array $b) => strnatcasecmp($a['roll_no'], $b['roll_no']));
        $queues[(string)$key] = array_values($students);
        $total += count($students);
    }

    // Biggest group first, so the pattern starts with the groups that need the most spreading.
    // PHP turns numeric-string array keys into ints, so normalise back to strings
    // before comparing keys with === anywhere below.
    $keys = array_map('strval', array_keys($queues));
    usort($keys, function (string $a, string $b) use ($queues): int {
        return count($queues[$b]) <=> count($queues[$a]) ?: strcmp($a, $b);
    });
    $k = count($keys);

    $next      = array_fill_keys($keys, 0);   // pointer into each queue
    $placed    = [];
    $capacity  = 0;
    $conflicts = 0;
    $step      = $alternateColumns ? 2 : 1;

    foreach ($rooms as $room) {
        $grid = [];   // [row][col] => group key, for neighbour checks
        for ($r = 1; $r <= $room['seat_rows']; $r++) {
            for ($c = 1; $c <= $room['seat_cols']; $c++) {
                if ($alternateColumns && $c % 2 === 0) {
                    continue;
                }
                $capacity++;

                $candidates = [];
                foreach ($keys as $key) {
                    if ($next[$key] < count($queues[$key])) {
                        $candidates[] = $key;
                    }
                }
                if (!$candidates) {
                    continue;   // everybody is seated; keep counting capacity only
                }

                $left = $grid[$r][$c - $step] ?? null;
                $up   = $grid[$r - 1][$c] ?? null;

                $good = array_values(array_filter(
                    $candidates,
                    fn(string $key) => $key !== $left && $key !== $up
                ));

                // Take the class with the most students still waiting (so big classes do not
                // pile up at the end). Ties go to the diagonal pattern, which staggers classes
                // neatly across the room. If every candidate matches a neighbour, take the best anyway.
                $pool      = $good ?: $candidates;
                $preferred = $keys[($r + $c) % $k];
                $chosen    = $pool[0];
                $best      = -1;
                foreach ($pool as $key) {
                    $remaining = count($queues[$key]) - $next[$key];
                    if ($remaining > $best || ($remaining === $best && $key === $preferred)) {
                        $best   = $remaining;
                        $chosen = $key;
                    }
                }

                if ($chosen === $left || $chosen === $up) {
                    $conflicts += ($chosen === $left ? 1 : 0) + ($chosen === $up ? 1 : 0);
                }

                $student = $queues[$chosen][$next[$chosen]++];
                $grid[$r][$c] = $chosen;
                $placed[] = [
                    'student_id'   => (int)$student['id'],
                    'subject_id'   => (int)$student['subject_id'],
                    'classroom_id' => (int)$room['id'],
                    'seat_row'     => $r,
                    'seat_col'     => $c,
                ];
            }
        }
    }

    return [
        'placements' => $placed,
        'unplaced'   => $total - count($placed),
        'capacity'   => $capacity,
        'conflicts'  => $conflicts,
    ];
}
