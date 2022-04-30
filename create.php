<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/repository.php';

ensure_session();
$pdo = guestbook_connect();
$errors = [];
$values = ['author_name' => '', 'author_email' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!guestbook_verify_csrf($submittedToken)) {
        http_response_code(403);
        $errors['form'] = 'Invalid security token. Please submit the form again.';
    }
    $rawName = (string) ($_POST['author_name'] ?? '');
    $rawEmail = (string) ($_POST['author_email'] ?? '');
    $rawMessage = (string) ($_POST['message'] ?? '');
    $values = [
        'author_name' => $rawName,
        'author_email' => $rawEmail,
        'message' => $rawMessage,
    ];
    if ($errors === []) {
        $validation = validate_entry_input($rawName, $rawEmail, $rawMessage);
        if ($validation['valid']) {
            create_entry(
                $pdo,
                $validation['data']['author_name'],
                $validation['data']['author_email'],
                $validation['data']['message']
            );
            set_flash('success', 'Guestbook entry added.');
            redirect_to('index.php');
        }
        $errors = $validation['errors'];
    }
}

$csrfToken = guestbook_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Guestbook</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="shell">
    <header class="page-header">
      <h1>Sign Guestbook</h1>
      <a class="btn btn-ghost" href="index.php">Back to Entries</a>
    </header>
    <section class="card">
      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-error"><?php echo e($errors['form']); ?></div>
      <?php endif; ?>
      <form method="post" action="create.php" class="stack">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="field<?php echo isset($errors['author_name']) ? ' field-invalid' : ''; ?>">
          <label for="author_name">Your Name</label>
          <input id="author_name" type="text" name="author_name" maxlength="60" required value="<?php echo e($values['author_name']); ?>">
          <?php if (isset($errors['author_name'])): ?>
            <div class="field-error"><?php echo e($errors['author_name']); ?></div>
          <?php endif; ?>
        </div>
        <div class="field<?php echo isset($errors['author_email']) ? ' field-invalid' : ''; ?>">
          <label for="author_email">Email (optional)</label>
          <input id="author_email" type="email" name="author_email" maxlength="120" value="<?php echo e($values['author_email']); ?>">
          <?php if (isset($errors['author_email'])): ?>
            <div class="field-error"><?php echo e($errors['author_email']); ?></div>
          <?php endif; ?>
        </div>
        <div class="field<?php echo isset($errors['message']) ? ' field-invalid' : ''; ?>">
          <label for="message">Message</label>
          <textarea id="message" name="message" rows="4" maxlength="500" required><?php echo e($values['message']); ?></textarea>
          <?php if (isset($errors['message'])): ?>
            <div class="field-error"><?php echo e($errors['message']); ?></div>
          <?php endif; ?>
        </div>
        <div>
          <button type="submit" class="btn btn-primary">Post Entry</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
