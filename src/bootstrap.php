<?php
// Loaded at the top of every page.

declare(strict_types=1);

date_default_timezone_set('America/Toronto');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/schedule.php';
require_once __DIR__ . '/checks.php';
require_once __DIR__ . '/xlsx.php';
require_once __DIR__ . '/teams_export.php';
