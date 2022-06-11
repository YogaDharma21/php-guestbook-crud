<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../repository.php';

$assertions = 0;

function gb_assert(bool $condition, string $label): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
}

function gb_assert_same(mixed $expected, mixed $actual, string $label): void
{
    gb_assert($expected === $actual, $label . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
}

$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'guestbook_test_' . bin2hex(random_bytes(6)) . '.sqlite';
try {
} finally {
    $pdo = null;
    gc_collect_cycles();
    foreach ([$tempDb, $tempDb . '-wal', $tempDb . '-shm', $tempDb . '-journal'] as $artifact) {
        if (is_file($artifact)) {
            unlink($artifact);
        }
    }
}

echo 'Guestbook tests: ' . $assertions . ' assertions passed' . PHP_EOL;
