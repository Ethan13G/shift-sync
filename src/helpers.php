<?php
// Small shared helpers: dates and weeks, shift lengths, formatting, and page layout.

declare(strict_types=1);

// The store's work week runs Sunday to Saturday.
// Overtime is counted per work week, so every page works one week at a time.

/** The Sunday that starts the week containing $date (today if empty or invalid). */
function weekStart(?string $date = null): DateTimeImmutable
{
    $day = null;
    if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date) ?: null;
    }
    $day = $day ?? new DateTimeImmutable('today');

    $daysSinceSunday = (int) $day->format('w');
    return $day->modify("-{$daysSinceSunday} days");
}

/** The seven days of the week that starts on $start. */
function weekDays(DateTimeImmutable $start): array
{
    $days = [];
    for ($i = 0; $i < 7; $i++) {
        $days[] = $start->modify("+{$i} days");
    }
    return $days;
}

/**
 * When a shift starts and ends, as full date-times.
 * If the end time is earlier than (or equal to) the start time, the shift runs past
 * midnight, so it ends on the next day. Example: 22:00 to 06:00.
 */
function shiftStartEnd(array $shift): array
{
    $start = new DateTimeImmutable($shift['shift_date'] . ' ' . $shift['start_time']);
    $end = new DateTimeImmutable($shift['shift_date'] . ' ' . $shift['end_time']);
    if ($end <= $start) {
        $end = $end->modify('+1 day');
    }
    return [$start, $end];
}

/** Length of a shift in minutes, including the unpaid break. */
function shiftLengthMinutes(array $shift): int
{
    [$start, $end] = shiftStartEnd($shift);
    return intdiv($end->getTimestamp() - $start->getTimestamp(), 60);
}

/** Paid minutes: shift length minus the unpaid break. */
function paidMinutes(array $shift): int
{
    return shiftLengthMinutes($shift) - (int) $shift['unpaid_break_minutes'];
}

/** '13:30' -> '1:30pm', '06:00' -> '6am' */
function formatTime(string $hhmm): string
{
    $time = new DateTimeImmutable('2000-01-01 ' . $hhmm);
    return $time->format('i') === '00' ? $time->format('ga') : $time->format('g:ia');
}

/** A shift's time range for display, e.g. '10:00pm–6:00am'. */
function formatShift(array $shift): string
{
    return formatTime($shift['start_time']) . '–' . formatTime($shift['end_time']);
}

/** 2880 -> '48 h', 2850 -> '47.5 h' */
function formatHours(int $minutes): string
{
    $hours = round($minutes / 60, 2);
    return rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.') . ' h';
}

/** Escape text for safe use in HTML. */
function h(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function weekLabel(DateTimeImmutable $start): string
{
    $end = $start->modify('+6 days');
    return 'Week of ' . $start->format('l, F j') . ' – ' . $end->format('l, F j, Y');
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Opening HTML shared by the app's pages. $active is the nav item to highlight. */
function renderHeader(string $title, string $active, DateTimeImmutable $week): void
{
    $weekParam = 'week=' . $week->format('Y-m-d');
    $nav = [
        'schedule' => ['index.php?' . $weekParam, 'Schedule'],
        'staff'    => ['staff.php?' . $weekParam, 'Staff & availability'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> · ShiftSync</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <div class="brand">ShiftSync <span class="brand-sub">enter the schedule once, send it to Teams</span></div>
    <nav>
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= h($href) ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
    <?php
}

function renderFooter(): void
{
    ?>
</main>
<footer class="footer">Student portfolio project. All names and schedules are made-up sample data.</footer>
</body>
</html>
    <?php
}
