<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/repository.php';

ensure_session();
$pdo = guestbook_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!guestbook_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        set_flash('error', 'Invalid security token.');
        redirect_to('index.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    delete_entry($pdo, $id);
    set_flash('success', 'Entry deleted.');
    redirect_to('index.php');
}
redirect_to('index.php');
