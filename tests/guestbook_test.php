<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../repository.php';

$assertions = 0;

function gb_assert(bool $condition, string $label): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
}

function gb_assert_same(mixed $expected, mixed $actual, string $label): void
{
    gb_assert($expected === $actual, $label . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
}

$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'guestbook_test_' . bin2hex(random_bytes(6)) . '.sqlite';
try {
    $pdo = guestbook_connect($tempDb);
    gb_assert(is_file($tempDb), 'Temp SQLite DB created in sys_get_temp_dir');
    $tableCount = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'entries'")->fetchColumn();
    gb_assert_same(1, $tableCount, 'entries table exists');
    $fkMode = (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn();
    gb_assert_same(1, $fkMode, 'foreign_keys pragma enabled');
    $badEmpty = validate_entry_input('', '', 'Hello world');
    gb_assert(!$badEmpty['valid'] && isset($badEmpty['errors']['author_name']), 'Empty author rejected');
    $badShort = validate_entry_input('A', '', 'Hello world');
    gb_assert(!$badShort['valid'] && isset($badShort['errors']['author_name']), '1-char author rejected');
    $badLong = validate_entry_input(str_repeat('x', 61), '', 'Hello world');
    gb_assert(!$badLong['valid'] && isset($badLong['errors']['author_name']), '61-char author rejected');
    $badEmail = validate_entry_input('Rina', 'not-an-email', 'Hello there');
    gb_assert(!$badEmail['valid'] && isset($badEmail['errors']['author_email']), 'Invalid email rejected');
    $okNoEmail = validate_entry_input('Rina', '   ', 'Hello there');
    gb_assert($okNoEmail['valid'], 'Blank email allowed');
    $okEmail = validate_entry_input('Rina', 'RINA@Example.COM', 'Hello there');
    gb_assert($okEmail['valid'] && $okEmail['data']['author_email'] === 'rina@example.com', 'Valid email lowercased');
    $badMsg = validate_entry_input('Rina', '', 'Hi');
    gb_assert(!$badMsg['valid'] && isset($badMsg['errors']['message']), 'Short message rejected');
    $badMsgLong = validate_entry_input('Rina', '', str_repeat('a', 501));
    gb_assert(!$badMsgLong['valid'] && isset($badMsgLong['errors']['message']), '501-char message rejected');
    $norm = validate_entry_input("  Rina  ", '', "Line1\r\nLine2");
    gb_assert($norm['valid'] && $norm['data']['message'] === "Line1\nLine2", 'CRLF normalized');
    $id1 = create_entry($pdo, 'Alice', 'alice@example.com', 'First entry here', '2022-05-01T10:00:00Z');
    gb_assert($id1 > 0, 'create_entry returns positive id');
    $found = find_entry($pdo, $id1);
    gb_assert($found !== null && $found['author_name'] === 'Alice', 'find_entry returns saved row');
    $updated = update_entry($pdo, $id1, 'Alice Tan', 'alice@example.com', 'Edited message body', '2022-05-01T12:00:00Z');
    gb_assert($updated, 'update_entry returns true on existing row');
    $afterEdit = find_entry($pdo, $id1);
    gb_assert_same('Alice Tan', $afterEdit['author_name'], 'Author name updated');
    gb_assert_same('2022-05-01T10:00:00Z', $afterEdit['created_at'], 'created_at preserved on update');
    gb_assert_same('2022-05-01T12:00:00Z', $afterEdit['updated_at'], 'updated_at refreshed on update');
    gb_assert(!update_entry($pdo, 999999, 'Nobody', '', 'Missing'), 'update_entry false for missing id');
    gb_assert(!delete_entry($pdo, 999999), 'delete_entry false for missing id');
    gb_assert(find_entry($pdo, 0) === null, 'find_entry returns null for non-positive id');
    $id2 = create_entry($pdo, 'Bob', '', 'Second entry stays', '2022-05-01T10:05:00Z');
    gb_assert(delete_entry($pdo, $id1), 'delete_entry removes target row');
    gb_assert(find_entry($pdo, $id1) === null, 'Deleted entry no longer exists');
    gb_assert(find_entry($pdo, $id2) !== null, 'Sibling entry remains intact');
    delete_entry($pdo, $id2);
    $pgEdge = compute_pagination(12, 99, 5);
    gb_assert_same(3, $pgEdge['total_pages'], '12 items at 5 per page gives 3 pages');
    gb_assert_same(3, $pgEdge['current_page'], 'High page clamps to last page');
    gb_assert_same(10, $pgEdge['offset'], 'Page 3 offset equals 10');
    $pgZero = compute_pagination(0, 0, 5);
    gb_assert_same(1, $pgZero['current_page'], 'Page 0 clamps to 1');
    gb_assert(!$pgZero['has_next'] && !$pgZero['has_prev'], 'Empty list has no prev or next');
    for ($i = 1; $i <= 12; $i++) {
        $ts = sprintf('2022-05-%02dT08:00:00Z', $i);
        create_entry($pdo, 'Guest ' . $i, '', 'Message number ' . $i, $ts);
    }
    $page1 = list_entries($pdo, 1, 5);
    gb_assert_same(5, count($page1['items']), 'Page 1 returns 5 rows');
    gb_assert_same('Guest 12', $page1['items'][0]['author_name'], 'Newest row first on page 1');
    $page3 = list_entries($pdo, 3, 5);
    gb_assert_same(2, count($page3['items']), 'Page 3 returns remaining 2 rows');
    gb_assert_same('Guest 1', $page3['items'][1]['author_name'], 'Oldest row last on page 3');
    create_entry($pdo, 'Nadia', '', 'Loved the clean SQLite guestbook', '2022-05-20T09:00:00Z');
    $foundSearch = list_entries($pdo, 1, 5, 'SQLite');
    gb_assert_same(1, count($foundSearch['items']), 'Search matches message text');
    gb_assert_same('Nadia', $foundSearch['items'][0]['author_name'], 'Search returns Nadia row');
    create_entry($pdo, 'WildCard', '', '100% tested_value!', '2022-05-21T09:00:00Z');
    $pctSearch = list_entries($pdo, 1, 5, '100%');
    gb_assert_same(1, count($pctSearch['items']), 'Literal percent matches only matching row');
    $underscoreSearch = list_entries($pdo, 1, 5, 'tested_value');
    gb_assert_same(1, count($underscoreSearch['items']), 'Literal underscore matches only matching row');
    $xss = '<script>alert("xss")</script> & \'test\'';
    $escaped = e($xss);
    gb_assert(!str_contains($escaped, '<script>'), 'e() escapes script opening tag');
    gb_assert(str_contains($escaped, '&quot;xss&quot;'), 'e() escapes double quotes');
    gb_assert(str_contains($escaped, '&#039;test&#039;'), 'e() escapes single quotes');
    $xssId = create_entry($pdo, '<b>Eve</b>', 'eve@example.com', '<img src=x onerror=alert(1)>', '2022-05-22T09:00:00Z');
    $xssRow = find_entry($pdo, $xssId);
    $cardHtml = render_entry_card($xssRow, 'tok"123');
    gb_assert(!str_contains($cardHtml, '<img '), 'render_entry_card escapes message HTML');
    gb_assert(!str_contains($cardHtml, '<b>Eve</b>'), 'render_entry_card escapes author HTML');
    gb_assert(str_contains($cardHtml, '&lt;img src=x onerror=alert(1)&gt;'), 'Escaped payload rendered safely');
    $navHtml = render_pagination_nav(['total_pages' => 3, 'current_page' => 2, 'has_prev' => true, 'has_next' => true, 'prev_page' => 1, 'next_page' => 3], 'hello world');
    gb_assert(str_contains($navHtml, 'page=1&q=hello+world'), 'Pagination nav preserves encoded search query');
    gb_assert(str_contains($navHtml, 'Page 2 of 3'), 'Pagination status shows current and total');
    $sess = [];
    $tok = guestbook_csrf_token($sess);
    gb_assert(strlen($tok) === 64, 'CSRF token is 64 hex chars');
    gb_assert(guestbook_verify_csrf($tok, $sess), 'Valid CSRF token passes');
    gb_assert(!guestbook_verify_csrf('wrong', $sess), 'Mismatched CSRF token fails');
    gb_assert(!guestbook_verify_csrf('', $sess), 'Empty CSRF token fails');
    $payload = "'; DROP TABLE entries; --";
    $sqliId = create_entry($pdo, $payload, '', $payload, '2022-05-23T09:00:00Z');
    gb_assert(find_entry($pdo, $sqliId)['author_name'] === $payload, 'Prepared statement stores SQL payload literally');
    $sqliSearch = list_entries($pdo, 1, 5, $payload);
    gb_assert_same(1, count($sqliSearch['items']), 'Prepared search handles SQL payload safely');
    $flashSession = [];
    set_flash('success', 'Saved!', $flashSession);
    $popped = consume_flash($flashSession);
    gb_assert_same('Saved!', $popped['text'], 'Flash text returned once');
    gb_assert(consume_flash($flashSession) === null, 'Flash cleared after consume');
    $utf8Valid = validate_entry_input('Hana Sato', '', 'Konbanwa');
    gb_assert($utf8Valid['valid'], 'Multi-byte friendly validator accepts names');
    $mbId = create_entry($pdo, 'Sora', '', 'Cafe menu notes', '2022-05-24T09:00:00Z');
    gb_assert(find_entry($pdo, $mbId) !== null, 'UTF-8 entry persisted');
    $banner = render_flash_banner(['type' => 'error', 'text' => 'Bad <input>']);
    gb_assert(str_contains($banner, 'alert-error') && str_contains($banner, 'Bad &lt;input&gt;'), 'Flash banner escapes HTML');
    gb_assert_same('', render_flash_banner(null), 'Null flash renders empty string');
    $fmt = format_entry_timestamp('2022-05-24T09:30:00Z');
    gb_assert_same('2022-05-24 09:30 UTC', $fmt, 'Entry timestamp formatted cleanly');
    $byAuthor = list_entries($pdo, 1, 5, 'Hana');
    gb_assert_same(0, count($byAuthor['items']), 'Non-matching author search returns zero items');
    $bySora = list_entries($pdo, 1, 5, 'Sora');
    gb_assert_same(1, count($bySora['items']), 'Author name search matches Sora');
    update_entry($pdo, $mbId, 'Sora', '', 'Updated cafe notes', '2022-05-24T11:00:00Z');
    $editedCard = render_entry_card(find_entry($pdo, $mbId), 'tok');
    gb_assert(str_contains($editedCard, 'Edited'), 'Edited badge rendered after updated_at changes');
} finally {
    $pdo = null;
    gc_collect_cycles();
    foreach ([$tempDb, $tempDb . '-wal', $tempDb . '-shm', $tempDb . '-journal'] as $artifact) {
        if (is_file($artifact)) {
            unlink($artifact);
        }
    }
}

echo 'Guestbook tests: ' . $assertions . ' assertions passed' . PHP_EOL;
