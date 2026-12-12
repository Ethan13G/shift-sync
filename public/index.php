<?php
// The weekly schedule: see it, and add and remove shifts.

declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$pdo = db();
$weekStart = weekStart($_GET['week'] ?? null);
$weekParam = $weekStart->format('Y-m-d');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        deleteShift($pdo, (int) ($_POST['id'] ?? 0));
        redirect("index.php?week={$weekParam}&done=deleted");
    }
    if ($action === 'add') {
        $errors = addShift($pdo, $_POST);
        if (!$errors) {
            redirect("index.php?week={$weekParam}&done=added");
        }
    }
}

$week = loadWeek($pdo, $weekStart);
$days = weekDays($weekStart);
$grid = shiftsByStaffAndDay($week['shifts']);
$totals = paidMinutesByStaff($week['shifts']);

$messages = ['added' => 'Shift added.', 'deleted' => 'Shift removed.'];
$done = $messages[$_GET['done'] ?? ''] ?? null;

renderHeader('Schedule', 'schedule', $weekStart);
?>

<div class="week-nav">
    <a class="button ghost" href="index.php?week=<?= $weekStart->modify('-7 days')->format('Y-m-d') ?>">&larr; Previous week</a>
    <h1><?= h(weekLabel($weekStart)) ?></h1>
    <a class="button ghost" href="index.php?week=<?= $weekStart->modify('+7 days')->format('Y-m-d') ?>">Next week &rarr;</a>
</div>

<?php if ($done): ?>
    <p class="notice ok"><?= h($done) ?></p>
<?php endif; ?>



<section id="schedule" class="table-wrap">
    <table class="schedule">
        <thead>
        <tr>
            <th class="who">Team member</th>
            <?php foreach ($days as $day): ?>
                <th><?= $day->format('D') ?><br><span class="date"><?= $day->format('M j') ?></span></th>
            <?php endforeach; ?>
            <th class="hours">Paid hours</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($week['staff'] as $id => $person): ?>
            <tr>
                <th class="who"><?= h($person['name']) ?><br><span class="dept"><?= h($person['department']) ?></span></th>
                <?php foreach ($days as $day): ?>
                    <?php $isOff = !isset($week['availability'][$id][(int) $day->format('w')]); ?>
                    <td class="<?= $isOff ? 'off' : '' ?>" title="<?= $isOff ? 'Not available this day' : '' ?>">
                        <?php foreach ($grid[$id][$day->format('Y-m-d')] ?? [] as $shift): ?>
                            <div class="chip">
                                <span><?= h(formatShift($shift)) ?></span>
                                <form method="post" action="index.php?week=<?= $weekParam ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $shift['id'] ?>">
                                    <button type="submit" class="remove" title="Remove this shift" aria-label="Remove this shift">&times;</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </td>
                <?php endforeach; ?>
                <td class="hours"><?= formatHours($totals[$id] ?? 0) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="legend"><span class="swatch off"></span> Not available that day</p>
</section>

<section id="add" class="panel">
    <h2>Add a shift</h2>
    <?php if ($errors): ?>
        <ul class="notice bad">
            <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="index.php?week=<?= $weekParam ?>" class="add-form">
        <input type="hidden" name="action" value="add">
        <label>Team member
            <select name="staff_id" required>
                <option value="">Choose…</option>
                <?php foreach ($week['staff'] as $id => $person): ?>
                    <option value="<?= $id ?>" <?= (int) ($_POST['staff_id'] ?? 0) === $id ? 'selected' : '' ?>><?= h($person['name']) ?> (<?= h($person['department']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Day
            <select name="shift_date" required>
                <?php foreach ($days as $day): ?>
                    <option value="<?= $day->format('Y-m-d') ?>" <?= ($_POST['shift_date'] ?? '') === $day->format('Y-m-d') ? 'selected' : '' ?>><?= $day->format('D M j') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Start
            <input type="time" name="start_time" value="<?= h($_POST['start_time'] ?? '') ?>" required>
        </label>
        <label>End
            <input type="time" name="end_time" value="<?= h($_POST['end_time'] ?? '') ?>" required>
        </label>
        <label>Unpaid break (min)
            <input type="number" name="unpaid_break_minutes" min="0" step="5" placeholder="Auto" value="<?= h($_POST['unpaid_break_minutes'] ?? '') ?>">
        </label>
        <label class="wide">Notes (optional)
            <input type="text" name="notes" maxlength="500" value="<?= h($_POST['notes'] ?? '') ?>">
        </label>
        <button type="submit" class="button primary">Add shift</button>
    </form>
    <p class="hint">An end time earlier than the start time means the shift ends the next morning. Leave the break blank to add 30 minutes to shifts over 5 hours.</p>
</section>

<?php renderFooter(); ?>
