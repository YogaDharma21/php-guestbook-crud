# php-guestbook-crud

PHP 8+ and PDO SQLite guestbook web application with server-side validation, pagination, search, CSRF protection, and full CRUD.

## Database and Files
- `schema.sql`: SQLite DDL for `entries` (`id`, `author_name`, `author_email`, `message`, `created_at`, `updated_at`) and descending index.
- `db.php`: PDO SQLite connection helper with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, disabled emulated prepares, and `GUESTBOOK_DB_PATH` override.
- `repository.php`: Prepared-statement CRUD, LIKE wildcard escaping, and paginated queries.

## Validation and Security
- Prepared PDO statements for every insert, lookup, count, search, update, and delete query.
- `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping via `e()` on all rendered fields.
- Timing-safe session CSRF tokens verified on create, edit, and delete POST handlers.
- Author name (2-60 chars), optional email format check, and message (3-500 chars) validation.

## Pages and Routes
- `index.php`: Paginated entry list (5 per page), keyword search, flash messages, and delete controls.
- `create.php`: Create form with sticky input values and per-field validation errors.
- `edit.php`: Load existing entry by ID (with 404 handling) and persist validated edits.
- `delete.php`: CSRF-verified POST deletion with GET confirmation fallback.

## Run Locally and Test
```bash
php -S localhost:8000
php tests/guestbook_test.php
```
