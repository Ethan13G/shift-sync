<?php
// Read-only list of the team and the hours each person can work.

declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$weekStart = weekStart($_GET['week'] ?? null);
$week = loadWeek(db(), $weekStart);
$dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

renderHeader('Staff & availability', 'staff', $weekStart);
?>

<h1>Staff &amp; availability</h1>
<p class="hint">The checks use these hours. The work email must match each person's Teams account, because Teams uses it to match a shift to a person.</p>

<section class="table-wrap">
    <table class="schedule staff">
        <thead>
        <tr>
            <th class="who">Team member</th>
            <th>Teams work email</th>
            <?php foreach ($dayNames as $name): ?><th><?= $name ?></th><?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($week['staff'] as $id => $person): ?>
            <tr>
                <th class="who"><?= h($person['name']) ?><br><span class="dept"><?= h($person['department']) ?></span></th>
                <td class="email"><?= h($person['email']) ?></td>
                <?php foreach ($dayNames as $weekday => $name): ?>
                    <?php $window = $week['availability'][$id][$weekday] ?? null; ?>
                    <td class="<?= $window ? '' : 'off' ?>">
                        <?= $window ? h(formatTime($window['start_time']) . '–' . formatTime($window['end_time'])) : '' ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php renderFooter(); ?>
