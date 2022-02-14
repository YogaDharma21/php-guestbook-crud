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
