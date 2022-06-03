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
    $validatedId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $id = is_int($validatedId) ? $validatedId : 0;
    if ($id > 0 && delete_entry($pdo, $id)) {
        set_flash('success', 'Guestbook entry deleted.');
    } else {
        set_flash('error', 'Guestbook entry was not found.');
    }
    redirect_to('index.php');
}

$validatedGetId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id = is_int($validatedGetId) ? $validatedGetId : 0;
$entry = $id > 0 ? find_entry($pdo, $id) : null;
if ($entry === null) {
    http_response_code(404);
}
$csrfToken = guestbook_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirm Delete</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="shell">
    <header class="page-header">
      <h1>Delete Entry</h1>
      <a class="btn btn-ghost" href="index.php">Cancel</a>
    </header>
    <?php if ($entry === null): ?>
      <section class="card empty-state"><p>Entry not found.</p></section>
    <?php else: ?>
      <section class="card stack">
        <p>Confirm deleting message from <strong><?php echo e((string) $entry['author_name']); ?></strong>?</p>
        <form method="post" action="delete.php">
          <input type="hidden" name="id" value="<?php echo e((string) $id); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
          <button type="submit" class="btn btn-danger">Confirm Delete</button>
        </form>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
