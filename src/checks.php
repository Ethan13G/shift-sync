<?php
// Schedule checks: catch mistakes before the schedule goes to Teams.

declare(strict_types=1);

// In Ontario, hours over 44 in a work week are paid at time and a half
// (Employment Standards Act, 2000).
const OVERTIME_THRESHOLD_MINUTES = 44 * 60;

/**
 * Finds mistakes in one week's schedule (the array from loadWeek()).
 * Each problem is ['type' => ..., 'label' => ..., 'staff_id' => ..., 'shift_ids' => [...], 'message' => ...].
 */
function findProblems(array $week): array
{
    $problems = array_merge(
        findDoubleBookings($week),
        findOvertime($week),
        findUnavailableShifts($week)
    );

    // Show problems in the order of the people in the schedule table.
    $order = array_flip(array_keys($week['staff']));
    usort($problems, fn ($a, $b) => $order[$a['staff_id']] <=> $order[$b['staff_id']]);

    return $problems;
}

/** Two shifts for the same person that overlap in time. */
function findDoubleBookings(array $week): array
{
    $byStaff = [];
    foreach ($week['shifts'] as $shift) {
        $byStaff[(int) $shift['staff_id']][] = $shift;
    }

    $problems = [];
    foreach ($byStaff as $staffId => $shifts) {
        $count = count($shifts);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                [$startA, $endA] = shiftStartEnd($shifts[$i]);
                [$startB, $endB] = shiftStartEnd($shifts[$j]);
                if ($startA < $endB && $startB < $endA) {
                    $name = $week['staff'][$staffId]['name'];
                    $day = $startA->format('D M j');
                    $problems[] = [
                        'type'      => 'double',
                        'label'     => 'Double-booked',
                        'staff_id'  => $staffId,
                        'shift_ids' => [(int) $shifts[$i]['id'], (int) $shifts[$j]['id']],
                        'message'   => "{$name} has two shifts that overlap on {$day}: "
                            . formatShift($shifts[$i]) . ' and ' . formatShift($shifts[$j]) . '.',
                    ];
                }
            }
        }
    }
    return $problems;
}

/** Anyone scheduled for more paid hours than the overtime threshold. */
function findOvertime(array $week): array
{
    $problems = [];
    foreach (paidMinutesByStaff($week['shifts']) as $staffId => $minutes) {
        if ($minutes > OVERTIME_THRESHOLD_MINUTES) {
            $name = $week['staff'][$staffId]['name'];
            $extra = formatHours($minutes - OVERTIME_THRESHOLD_MINUTES);
            $problems[] = [
                'type'      => 'overtime',
                'label'     => 'Overtime',
                'staff_id'  => $staffId,
                'shift_ids' => [],
                'message'   => "{$name} is scheduled for " . formatHours($minutes) . " this week, {$extra} past "
                    . 'the 44-hour line. In Ontario those hours are paid at time and a half.',
            ];
        }
    }
    return $problems;
}

/** Shifts on a day the person can't work, or outside the hours they can work. */
function findUnavailableShifts(array $week): array
{
    $problems = [];
    foreach ($week['shifts'] as $shift) {
        $staffId = (int) $shift['staff_id'];
        $name = $week['staff'][$staffId]['name'];
        [$start, $end] = shiftStartEnd($shift);
        $weekday = (int) $start->format('w');
        $window = $week['availability'][$staffId][$weekday] ?? null;

        if ($window === null) {
            $problems[] = [
                'type'      => 'availability',
                'label'     => 'Not available',
                'staff_id'  => $staffId,
                'shift_ids' => [(int) $shift['id']],
                'message'   => "{$name} is not available on {$start->format('l')}s, but has a shift on "
                    . $start->format('D M j') . ' (' . formatShift($shift) . ').',
            ];
            continue;
        }

        // The window is anchored to the shift's day and, like a shift, can run past midnight.
        [$windowStart, $windowEnd] = shiftStartEnd([
            'shift_date' => $shift['shift_date'],
            'start_time' => $window['start_time'],
            'end_time'   => $window['end_time'],
        ]);
        if ($start < $windowStart || $end > $windowEnd) {
            $problems[] = [
                'type'      => 'availability',
                'label'     => 'Not available',
                'staff_id'  => $staffId,
                'shift_ids' => [(int) $shift['id']],
                'message'   => "{$name}'s shift on " . $start->format('D M j') . ' (' . formatShift($shift)
                    . ') is outside the hours they can work that day ('
                    . formatTime($window['start_time']) . '–' . formatTime($window['end_time']) . ').',
            ];
        }
    }
    return $problems;
}

/** Ids of every shift involved in a problem, for highlighting: [shift_id => true]. */
function problemShiftIds(array $problems): array
{
    $ids = [];
    foreach ($problems as $problem) {
        foreach ($problem['shift_ids'] as $id) {
            $ids[$id] = true;
        }
    }
    return $ids;
}

/** Staff ids scheduled into overtime: [staff_id => true]. */
function overtimeStaffIds(array $problems): array
{
    $ids = [];
    foreach ($problems as $problem) {
        if ($problem['type'] === 'overtime') {
            $ids[$problem['staff_id']] = true;
        }
    }
    return $ids;
}
