<?php
// Print view: the paper schedule for the staff room, made from the same data as the Teams export.

declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$weekStart = weekStart($_GET['week'] ?? null);
$week = loadWeek(db(), $weekStart);
$days = weekDays($weekStart);
$grid = shiftsByStaffAndDay($week['shifts']);
$totals = paidMinutesByStaff($week['shifts']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Schedule: <?= h(weekLabel($weekStart)) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="print-page">
<div class="print-tools">
    <a class="button ghost" href="index.php?week=<?= $weekStart->format('Y-m-d') ?>">&larr; Back to schedule</a>
    <button class="button primary" onclick="window.print()">Print</button>
</div>

<div id="sheet" class="sheet">
    <h1>Staff schedule</h1>
    <p class="sheet-week"><?= h(weekLabel($weekStart)) ?></p>
    <table class="paper">
        <thead>
        <tr>
            <th class="who">Name</th>
            <?php foreach ($days as $day): ?>
                <th><?= $day->format('D') ?> <?= $day->format('M j') ?></th>
            <?php endforeach; ?>
            <th>Hours</th>
        </tr>
        </thead>
        <tbody>
        <?php $department = null; ?>
        <?php foreach ($week['staff'] as $id => $person): ?>
            <?php if ($person['department'] !== $department): $department = $person['department']; ?>
                <tr class="dept-row"><td colspan="9"><?= h($department) ?></td></tr>
            <?php endif; ?>
            <tr>
                <td class="who"><?= h($person['name']) ?></td>
                <?php foreach ($days as $day): ?>
                    <td>
                        <?php foreach ($grid[$id][$day->format('Y-m-d')] ?? [] as $shift): ?>
                            <div><?= h(formatShift($shift)) ?></div>
                        <?php endforeach; ?>
                    </td>
                <?php endforeach; ?>
                <td><?= formatHours($totals[$id] ?? 0) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="sheet-note">Printed from ShiftSync, from the same data as the Teams export.</p>
</div>
</body>
</html>
