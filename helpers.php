<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function str_len(string $value): int
{
    return strlen($value);
}

function normalize_text(string $value): string
{
    return trim($value);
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
