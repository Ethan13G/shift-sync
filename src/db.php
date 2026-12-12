<?php
// Database connection. The first time the app runs, this creates the
// SQLite file in data/ and fills it with sample staff and shifts.

declare(strict_types=1);

const DB_PATH = __DIR__ . '/../data/schedule.sqlite';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException(
            'PHP\'s SQLite driver is turned off. Open php.ini, remove the ";" in front of ' .
            '"extension=pdo_sqlite", save, and start the server again.'
        );
    }

    if (!is_dir(dirname(DB_PATH))) {
        mkdir(dirname(DB_PATH), 0777, true);
    }
    $isNew = !file_exists(DB_PATH);

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        $pdo->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
        require_once __DIR__ . '/seed.php';
        seedSampleData($pdo);
    }

    return $pdo;
}
