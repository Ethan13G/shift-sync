<?php
// Export for Teams: preview the rows, then download the Excel file for Teams Shifts.

declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$weekStart = weekStart($_GET['week'] ?? null);
$weekParam = $weekStart->format('Y-m-d');
$week = loadWeek(db(), $weekStart);
$problems = findProblems($week);

if (isset($_GET['download'])) {
    $file = buildShiftsWorkbook($week);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="teams-shifts-' . $weekParam . '.xlsx"');
    header('Content-Length: ' . strlen($file));
    echo $file;
    exit;
}

$rows = shiftsImportRows($week);

/** How a cell looks in the preview: dates and times as Teams will read them. */
function previewCell($value): string
{
    if (is_array($value) && isset($value['date'])) {
        return $value['date']->format('m/d/Y');
    }
    if (is_array($value) && isset($value['time'])) {
        return $value['time'];
    }
    return (string) ($value ?? '');
}

renderHeader('Export for Teams', 'schedule', $weekStart);
?>

<div class="week-nav">
    <a class="button ghost" href="index.php?week=<?= $weekParam ?>">&larr; Back to schedule</a>
    <h1>Export for Teams: <?= h(weekLabel($weekStart)) ?></h1>
    <span></span>
</div>

<?php if ($problems): ?>
    <section class="panel bad">
        <h2>This week still has <?= count($problems) ?> <?= count($problems) === 1 ? 'problem' : 'problems' ?></h2>
        <p>Fix them on the <a href="index.php?week=<?= $weekParam ?>#checks">schedule</a> first, so the mistakes don't reach Teams. You can still download the file if you need to.</p>
    </section>
<?php else: ?>
    <section class="panel good">
        <h2>Ready for Teams</h2>
        <p>The checks found no problems. In Teams, open <strong>Shifts</strong>, choose <strong>More options &rsaquo; Import schedule</strong>, and upload this file. Nobody has to type the shifts in.</p>
    </section>
<?php endif; ?>

<div class="actions">
    <a class="button primary" href="export.php?week=<?= $weekParam ?>&amp;download=1">Download Excel file (<?= count($rows) ?> shifts)</a>
</div>

<section id="preview" class="table-wrap">
    <p class="hint">Preview of the <strong>Shifts</strong> sheet. The columns are in the same order as Microsoft's import template.</p>
    <table class="preview">
        <thead>
        <tr><?php foreach (SHIFTS_COLUMNS as $column): ?><th><?= h($column) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><?php foreach ($row as $value): ?><td><?= h(previewCell($value)) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php renderFooter(); ?>
