<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function create_entry(PDO $pdo, string $authorName, string $authorEmail, string $message, ?string $now = null): int
{
    $ts = $now ?? gmdate('Y-m-d\TH:i:s\Z');
    $stmt = $pdo->prepare(
        'INSERT INTO entries (author_name, author_email, message, created_at, updated_at) VALUES (:author_name, :author_email, :message, :created_at, :updated_at)'
    );
    $stmt->execute([
        ':author_name' => normalize_text($authorName),
        ':author_email' => strtolower(normalize_text($authorEmail)),
        ':message' => normalize_text($message),
        ':created_at' => $ts,
        ':updated_at' => $ts,
    ]);
    return (int) $pdo->lastInsertId();
}
