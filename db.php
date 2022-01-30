<?php
declare(strict_types=1);

function guestbook_db_path(): string
{
    return __DIR__ . '/data/guestbook.sqlite';
}

function guestbook_connect(?string $dbPath = null): PDO
{
    $path = $dbPath ?? guestbook_db_path();
    $pdo = new PDO('sqlite:' . $path);
    return $pdo;
}
