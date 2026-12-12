<?php
// Reading and changing the schedule in the database.

declare(strict_types=1);

/**
 * Everything needed to show or check one week:
 *  - staff:        every team member, keyed by id
 *  - availability: [staff_id][weekday] => ['start_time' => ..., 'end_time' => ...]
 *  - shifts:       the week's shifts, in order of start
 */
function loadWeek(PDO $pdo, DateTimeImmutable $weekStart): array
{
    $staff = [];
    foreach ($pdo->query('SELECT * FROM staff ORDER BY department, name') as $row) {
        $staff[(int) $row['id']] = $row;
    }

    $availability = [];
    foreach ($pdo->query('SELECT * FROM availability') as $row) {
        $availability[(int) $row['staff_id']][(int) $row['weekday']] = $row;
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM shifts
         WHERE shift_date >= :from AND shift_date < :to
         ORDER BY shift_date, start_time'
    );
    $stmt->execute([
        ':from' => $weekStart->format('Y-m-d'),
        ':to'   => $weekStart->modify('+7 days')->format('Y-m-d'),
    ]);

    return [
        'start'        => $weekStart,
        'staff'        => $staff,
        'availability' => $availability,
        'shifts'       => $stmt->fetchAll(),
    ];
}

/**
 * Checks a new shift from the form and saves it.
 * Returns a list of error messages; an empty list means the shift was saved.
 */
function addShift(PDO $pdo, array $input): array
{
    $errors = [];

    $staffId = (int) ($input['staff_id'] ?? 0);
    $date = (string) ($input['shift_date'] ?? '');
    $start = (string) ($input['start_time'] ?? '');
    $end = (string) ($input['end_time'] ?? '');
    $break = trim((string) ($input['unpaid_break_minutes'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));

    $exists = $pdo->prepare('SELECT COUNT(*) FROM staff WHERE id = ?');
    $exists->execute([$staffId]);
    if ((int) $exists->fetchColumn() === 0) {
        $errors[] = 'Choose who the shift is for.';
    }
    if (!DateTimeImmutable::createFromFormat('!Y-m-d', $date)) {
        $errors[] = 'Choose the day of the shift.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $start) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $end)) {
        $errors[] = 'Enter a start time and an end time.';
    } elseif ($start === $end) {
        $errors[] = 'The start and end time are the same.';
    }
    if ($break !== '' && !preg_match('/^\d+$/', $break)) {
        $errors[] = 'The unpaid break must be a whole number of minutes.';
    }
    if (preg_match_all('/./su', $notes) > 500) {
        $errors[] = 'Notes can be at most 500 characters (the limit in Teams Shifts).';
    }
    if ($errors) {
        return $errors;
    }

    $shift = ['shift_date' => $date, 'start_time' => $start, 'end_time' => $end, 'unpaid_break_minutes' => 0];
    $length = shiftLengthMinutes($shift);

    // Blank break: 30 minutes on shifts longer than 5 hours. In Ontario, nobody may work
    // more than 5 hours in a row without a 30-minute eating period.
    $breakMinutes = $break === '' ? ($length > 300 ? 30 : 0) : (int) $break;
    if ($breakMinutes >= $length) {
        return ['The unpaid break must be shorter than the shift.'];
    }

    $insert = $pdo->prepare(
        'INSERT INTO shifts (staff_id, shift_date, start_time, end_time, unpaid_break_minutes, notes)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$staffId, $date, $start, $end, $breakMinutes, $notes]);

    return [];
}

function deleteShift(PDO $pdo, int $shiftId): void
{
    $pdo->prepare('DELETE FROM shifts WHERE id = ?')->execute([$shiftId]);
}

/** The week's shifts grouped as [staff_id][Y-m-d] => list of shifts. */
function shiftsByStaffAndDay(array $shifts): array
{
    $grouped = [];
    foreach ($shifts as $shift) {
        $grouped[(int) $shift['staff_id']][$shift['shift_date']][] = $shift;
    }
    return $grouped;
}

/** Total paid minutes per staff member for the week: [staff_id] => minutes. */
function paidMinutesByStaff(array $shifts): array
{
    $totals = [];
    foreach ($shifts as $shift) {
        $id = (int) $shift['staff_id'];
        $totals[$id] = ($totals[$id] ?? 0) + paidMinutes($shift);
    }
    return $totals;
}
