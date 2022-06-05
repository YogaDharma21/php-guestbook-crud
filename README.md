# php-guestbook-crud

PHP 8+ and PDO SQLite guestbook web application with server-side validation, pagination, search, CSRF protection, and full CRUD.

## Database and Files
- `schema.sql`: SQLite DDL for `entries` (`id`, `author_name`, `author_email`, `message`, `created_at`, `updated_at`) and descending index.
- `db.php`: PDO SQLite connection helper with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, disabled emulated prepares, and `GUESTBOOK_DB_PATH` override.
- `repository.php`: Prepared-statement CRUD, LIKE wildcard escaping, and paginated queries.
