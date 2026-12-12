<?php
// Made-up sample data, so the app has something to show the first time it runs.
// "This week" contains three planted mistakes for the checks to find;
// "next week" is clean and ready to export.

declare(strict_types=1);

function seedSampleData(PDO $pdo): void
{
    // name, department, availability by weekday (0 = Sunday): [start, end]
    $people = [
        ['Avery Thompson', 'Front End', [1 => ['08:00', '17:00'], 2 => ['08:00', '17:00'], 3 => ['08:00', '17:00'], 4 => ['08:00', '17:00'], 5 => ['08:00', '17:00']]],
        ['Priya Sharma',   'Front End', array_fill(0, 7, ['15:00', '23:00'])],
        ['Sofia Rossi',    'Front End', [0 => ['12:00', '23:00'], 4 => ['12:00', '23:00'], 5 => ['12:00', '23:00'], 6 => ['12:00', '23:00']]],
        ['Jordan Patel',   'Grocery',   array_fill(0, 7, ['06:00', '23:00'])],
        ['Liam O\'Connor', 'Grocery',   [0 => ['21:00', '07:00'], 1 => ['21:00', '07:00'], 2 => ['21:00', '07:00'], 3 => ['21:00', '07:00'], 4 => ['21:00', '07:00']]],
        ['Maya Chen',      'Produce',   [0 => ['06:00', '15:00'], 1 => ['06:00', '15:00'], 2 => ['06:00', '15:00'], 3 => ['06:00', '15:00'], 4 => ['06:00', '15:00'], 5 => ['06:00', '15:00']]],
        ['Daniel Kim',     'Produce',   [2 => ['10:00', '20:00'], 3 => ['10:00', '20:00'], 4 => ['10:00', '20:00'], 5 => ['10:00', '20:00'], 6 => ['10:00', '20:00']]],
        ['Noah Williams',  'Deli',      [1 => ['07:00', '19:00'], 2 => ['07:00', '19:00'], 3 => ['07:00', '19:00'], 4 => ['07:00', '19:00'], 5 => ['07:00', '19:00'], 6 => ['07:00', '19:00']]],
    ];

    $insertStaff = $pdo->prepare('INSERT INTO staff (name, email, department) VALUES (?, ?, ?)');
    $insertAvailability = $pdo->prepare('INSERT INTO availability (staff_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)');

    $ids = [];
    foreach ($people as [$name, $department, $availability]) {
        $email = strtolower(preg_replace('/[^a-z.]/i', '', str_replace(' ', '.', $name))) . '@store123.example.com';
        $insertStaff->execute([$name, $email, $department]);
        $id = (int) $pdo->lastInsertId();
        $ids[$name] = $id;
        foreach ($availability as $weekday => [$start, $end]) {
            $insertAvailability->execute([$id, $weekday, $start, $end]);
        }
    }

    // Shifts: name, day of week (0 = Sunday), start, end, unpaid break in minutes
    $thisWeek = [
        // Jordan: six 8-hour shifts = 48 paid hours, over the 44-hour overtime line
        ['Jordan Patel', 0, '06:00', '14:30', 30], ['Jordan Patel', 1, '06:00', '14:30', 30],
        ['Jordan Patel', 2, '06:00', '14:30', 30], ['Jordan Patel', 3, '06:00', '14:30', 30],
        ['Jordan Patel', 4, '06:00', '14:30', 30], ['Jordan Patel', 5, '06:00', '14:30', 30],
        // Sofia: booked twice on Friday, and the two shifts overlap
        ['Sofia Rossi', 0, '12:00', '18:00', 30], ['Sofia Rossi', 5, '12:00', '17:00', 0],
        ['Sofia Rossi', 5, '16:00', '21:00', 0], ['Sofia Rossi', 6, '14:00', '22:00', 30],
        // Maya: scheduled on Saturday, a day she is not available
        ['Maya Chen', 1, '06:00', '14:30', 30], ['Maya Chen', 3, '06:00', '14:30', 30],
        ['Maya Chen', 4, '06:00', '14:30', 30], ['Maya Chen', 6, '06:00', '14:30', 30],
    ];
    $nextWeek = [
        ['Jordan Patel', 1, '06:00', '14:30', 30], ['Jordan Patel', 2, '06:00', '14:30', 30],
        ['Jordan Patel', 3, '06:00', '14:30', 30], ['Jordan Patel', 4, '06:00', '14:30', 30],
        ['Jordan Patel', 5, '06:00', '14:30', 30],
        ['Sofia Rossi', 0, '12:00', '18:00', 30], ['Sofia Rossi', 5, '16:00', '21:00', 0],
        ['Sofia Rossi', 6, '14:00', '22:00', 30],
        ['Maya Chen', 1, '06:00', '14:30', 30], ['Maya Chen', 3, '06:00', '14:30', 30],
        ['Maya Chen', 4, '06:00', '14:30', 30],
    ];
    $everyWeek = [
        ['Avery Thompson', 1, '08:00', '16:30', 30], ['Avery Thompson', 2, '08:00', '16:30', 30],
        ['Avery Thompson', 4, '08:00', '16:30', 30], ['Avery Thompson', 5, '09:00', '13:00', 0],
        ['Priya Sharma', 0, '17:00', '22:00', 0], ['Priya Sharma', 2, '17:00', '22:00', 0],
        ['Priya Sharma', 3, '17:00', '22:00', 0], ['Priya Sharma', 6, '15:00', '22:00', 30],
        // Liam works overnight: 10:00pm to 6:00am the next morning
        ['Liam O\'Connor', 0, '22:00', '06:00', 30], ['Liam O\'Connor', 1, '22:00', '06:00', 30],
        ['Liam O\'Connor', 2, '22:00', '06:00', 30], ['Liam O\'Connor', 3, '22:00', '06:00', 30],
        ['Daniel Kim', 2, '11:00', '19:30', 30], ['Daniel Kim', 4, '11:00', '19:30', 30],
        ['Daniel Kim', 6, '10:00', '18:30', 30],
        ['Noah Williams', 1, '07:00', '15:30', 30], ['Noah Williams', 3, '07:00', '15:30', 30],
        ['Noah Williams', 5, '10:00', '18:30', 30], ['Noah Williams', 6, '07:00', '15:30', 30],
    ];

    $insertShift = $pdo->prepare(
        'INSERT INTO shifts (staff_id, shift_date, start_time, end_time, unpaid_break_minutes) VALUES (?, ?, ?, ?, ?)'
    );
    $weeks = [
        [weekStart(), array_merge($thisWeek, $everyWeek)],
        [weekStart()->modify('+7 days'), array_merge($nextWeek, $everyWeek)],
    ];
    foreach ($weeks as [$start, $shifts]) {
        foreach ($shifts as [$name, $weekday, $from, $to, $break]) {
            $date = $start->modify("+{$weekday} days")->format('Y-m-d');
            $insertShift->execute([$ids[$name], $date, $from, $to, $break]);
        }
    }
}
