<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function str_len(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    return strlen($value);
}

function normalize_text(string $value): string
{
    $normalized = str_replace(["\r\n", "\r"], "\n", trim($value));
    $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $normalized);
    return is_string($cleaned) ? $cleaned : $normalized;
}

function validate_entry_input(string $authorName, string $authorEmail, string $message): array
{
    $name = normalize_text($authorName);
    $email = strtolower(normalize_text($authorEmail));
    $body = normalize_text($message);
    $errors = [];

    $nameLen = str_len($name);
    if ($name === '') {
        $errors['author_name'] = 'Name is required.';
    } elseif ($nameLen < 2 || $nameLen > 60) {
        $errors['author_name'] = 'Name must be between 2 and 60 characters.';
    }

    if ($email !== '') {
        if (str_len($email) > 120 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['author_email'] = 'Please enter a valid email address.';
        }
    }

    $bodyLen = str_len($body);
    if ($body === '') {
        $errors['message'] = 'Message is required.';
    } elseif ($bodyLen < 3 || $bodyLen > 500) {
        $errors['message'] = 'Message must be between 3 and 500 characters.';
    }

    return [
        'valid' => $errors === [],
        'errors' => $errors,
        'data' => [
            'author_name' => $name,
            'author_email' => $email,
            'message' => $body,
        ],
    ];
}

function compute_pagination(int $totalItems, int $page, int $perPage = 5): array
{
    $safePerPage = max(1, min(50, $perPage));
    $safeTotal = max(0, $totalItems);
    $totalPages = max(1, (int) ceil($safeTotal / $safePerPage));
    $currentPage = max(1, min($totalPages, $page));
    $offset = ($currentPage - 1) * $safePerPage;
    return [
        'total_items' => $safeTotal,
        'per_page' => $safePerPage,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => max(1, $currentPage - 1),
        'next_page' => min($totalPages, $currentPage + 1),
    ];
}

function ensure_session(): void
{
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
}

function set_flash(string $type, string $text, ?array &$session = null): void
{
    if ($session === null) {
        ensure_session();
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        $_SESSION['_flash'] = ['type' => $type, 'text' => $text];
        return;
    }
    $session['_flash'] = ['type' => $type, 'text' => $text];
}

function consume_flash(?array &$session = null): ?array
{
    if ($session === null) {
        ensure_session();
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
    if (!isset($session['_flash']) || !is_array($session['_flash'])) {
        return null;
    }
    $flash = $session['_flash'];
    unset($session['_flash']);
    return $flash;
}

function redirect_to(string $location): never
{
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('Location: ' . $location);
    }
    exit;
}

function guestbook_csrf_token(?array &$session = null): string
{
    if ($session === null) {
        ensure_session();
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
    if (empty($session['_csrf_token']) || !is_string($session['_csrf_token'])) {
        $session['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $session['_csrf_token'];
}

function guestbook_verify_csrf(?string $token, ?array &$session = null): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }
    $expected = guestbook_csrf_token($session);
    return hash_equals($expected, $token);
}

function format_entry_timestamp(string $iso): string
{
    $ts = strtotime($iso);
    if ($ts === false) {
        return $iso;
    }
    return gmdate('Y-m-d H:i', $ts) . ' UTC';
}

function render_flash_banner(?array $flash): string
{
    if ($flash === null) {
        return '';
    }
    $type = ($flash['type'] ?? 'info') === 'error' ? 'alert-error' : 'alert-success';
    $text = e((string) ($flash['text'] ?? ''));
    return '<div class="alert ' . $type . '" role="status">' . $text . '</div>';
}

function render_entry_card(array $entry, string $csrfToken): string
{
    $id = (int) ($entry['id'] ?? 0);
    $name = e((string) ($entry['author_name'] ?? ''));
    $email = trim((string) ($entry['author_email'] ?? ''));
    $message = nl2br(e((string) ($entry['message'] ?? '')));
    $created = e(format_entry_timestamp((string) ($entry['created_at'] ?? '')));
    $updatedRaw = (string) ($entry['updated_at'] ?? '');
    $createdRaw = (string) ($entry['created_at'] ?? '');
    $emailHtml = $email !== '' ? '<span class="entry-email">' . e($email) . '</span>' : '';
    $editedHtml = ($updatedRaw !== '' && $updatedRaw !== $createdRaw) ? '<span class="badge-muted">Edited</span>' : '';
    $token = e($csrfToken);
    return '<article class="card entry-card">'
        . '<div class="entry-head">'
        . '<div class="entry-author"><strong>' . $name . '</strong>' . $emailHtml . '</div>'
        . '<div class="entry-meta"><span class="timestamp">' . $created . '</span>' . $editedHtml . '</div>'
        . '</div>'
        . '<p class="entry-body">' . $message . '</p>'
        . '<div class="entry-actions">'
        . '<a class="btn btn-ghost" href="edit.php?id=' . $id . '">Edit</a>'
        . '<form method="post" action="delete.php" class="inline-form">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="csrf_token" value="' . $token . '">'
        . '<button type="submit" class="btn btn-danger">Delete</button>'
        . '</form>'
        . '</div>'
        . '</article>';
}

function render_pagination_nav(array $pagination, string $query = ''): string
{
    $totalPages = (int) ($pagination['total_pages'] ?? 1);
    $current = (int) ($pagination['current_page'] ?? 1);
    if ($totalPages <= 1) {
        return '';
    }
    $qParam = trim($query) !== '' ? '&q=' . urlencode(trim($query)) : '';
    $parts = ['<nav class="pagination" aria-label="Guestbook pages">'];
    if (!empty($pagination['has_prev'])) {
        $prev = (int) $pagination['prev_page'];
        $parts[] = '<a class="btn btn-ghost" href="index.php?page=' . $prev . $qParam . '">Previous</a>';
    } else {
        $parts[] = '<span class="btn btn-disabled">Previous</span>';
    }
    $parts[] = '<span class="page-status">Page ' . $current . ' of ' . $totalPages . '</span>';
    if (!empty($pagination['has_next'])) {
        $next = (int) $pagination['next_page'];
        $parts[] = '<a class="btn btn-ghost" href="index.php?page=' . $next . $qParam . '">Next</a>';
    } else {
        $parts[] = '<span class="btn btn-disabled">Next</span>';
    }
    $parts[] = '</nav>';
    return implode('', $parts);
}
