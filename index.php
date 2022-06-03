<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/repository.php';

ensure_session();
$pdo = guestbook_connect();
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$query = normalize_text((string) ($_GET['q'] ?? ''));
$result = list_entries($pdo, $page, 5, $query);
$entries = $result['items'];
$pagination = $result['pagination'];
$flash = consume_flash();
$csrfToken = guestbook_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Guestbook</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="shell">
    <header class="page-header">
      <div>
        <h1>Guestbook</h1>
        <span class="count-badge"><?php echo e((string) $pagination['total_items']); ?> entries</span>
      </div>
      <a class="btn btn-primary" href="create.php">Sign Guestbook</a>
    </header>
    <?php echo render_flash_banner($flash); ?>
    <form method="get" action="index.php" class="search-bar">
      <input type="search" name="q" value="<?php echo e($query); ?>" placeholder="Search by author or message">
      <button type="submit" class="btn">Search</button>
      <?php if ($query !== ''): ?>
        <a class="btn btn-ghost" href="index.php">Clear</a>
      <?php endif; ?>
    </form>
    <?php if ($entries === []): ?>
      <section class="card empty-state">
        <p>No guestbook entries match your view yet.</p>
        <a class="btn btn-primary" href="create.php">Write the first message</a>
      </section>
    <?php else: ?>
      <section class="entry-list">
        <?php foreach ($entries as $entry): ?>
          <?php echo render_entry_card($entry, $csrfToken); ?>
        <?php endforeach; ?>
      </section>
      <?php echo render_pagination_nav($pagination, $query); ?>
    <?php endif; ?>
  </main>
</body>
</html>
