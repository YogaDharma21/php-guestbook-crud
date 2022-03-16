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

function find_entry(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, author_name, author_email, message, created_at, updated_at FROM entries WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function count_entries(PDO $pdo, string $search = ''): int
{
    $trimmed = trim($search);
    if ($trimmed !== '') {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed);
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM entries WHERE author_name LIKE :q ESCAPE '!' OR message LIKE :q ESCAPE '!'");
        $stmt->execute([':q' => '%' . $escaped . '%']);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM entries');
        $stmt->execute();
    }
    return (int) $stmt->fetchColumn();
}

function list_entries(PDO $pdo, int $page = 1, int $perPage = 5, string $search = ''): array
{
    $safePerPage = $perPage;
    $total = count_entries($pdo, $search);
    $pagination = compute_pagination($total, $page, $safePerPage);
    $trimmed = trim($search);
    $where = $trimmed !== '' ? " WHERE author_name LIKE :q ESCAPE '!' OR message LIKE :q ESCAPE '!'" : '';
    $sql = 'SELECT id, author_name, author_email, message, created_at, updated_at FROM entries' . $where . ' ORDER BY created_at DESC, id DESC';
    $sql .= ' LIMIT :limit OFFSET :offset';
    $stmt = $pdo->prepare($sql);
    if ($trimmed !== '') {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed);
        $stmt->bindValue(':q', '%' . $escaped . '%', PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int) $pagination['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int) $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    return [
        'items' => $stmt->fetchAll(),
        'pagination' => $pagination,
        'search' => trim($search),
    ];
}

function update_entry(PDO $pdo, int $id, string $authorName, string $authorEmail, string $message, ?string $now = null): bool
{
    if ($id <= 0) {
        return false;
    }
    $ts = $now ?? gmdate('Y-m-d\TH:i:s\Z');
    $stmt = $pdo->prepare(
        'UPDATE entries SET author_name = :author_name, author_email = :author_email, message = :message, updated_at = :updated_at WHERE id = :id'
    );
    $stmt->execute([
        ':author_name' => normalize_text($authorName),
        ':author_email' => strtolower(normalize_text($authorEmail)),
        ':message' => normalize_text($message),
        ':updated_at' => $ts,
        ':id' => $id,
    ]);
    return $stmt->rowCount() > 0;
}

function delete_entry(PDO $pdo, int $id): bool
{
    if ($id <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM entries WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}
