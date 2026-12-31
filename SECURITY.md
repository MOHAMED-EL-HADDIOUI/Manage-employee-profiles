# Security deployment notes

## Database configuration
The application now reads database credentials only from process environment variables:
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`.
PHP does not automatically load `.env` files; configure these values in Apache/PHP-FPM,
your container, or the hosting provider's secret manager. Use a dedicated database
account with only the permissions required by this application. Do not use MySQL
`root` for the web application. Set `APP_ADMIN_CIN` to the CIN of the one administrator
account allowed to use the legacy vehicle insertion page. If this variable is unset,
that page remains unavailable.

## Existing database migration
Before deploying the new PHP code to an existing database:

1. Take a verified backup.
2. Run `migrations/20261231_password_hash_column.sql` to widen the password column.
3. If you use the legacy vehicle insertion page, run `migrations/20261231_create_automobile_table.sql`.
4. Configure the database environment variables, including `APP_ADMIN_CIN` for the administrator account.
5. Run `php scripts/migrate-legacy-passwords.php` from the repository root. This
   CLI-only script hashes legacy plaintext password values in one transaction.
6. Deploy the application code and verify a test account can sign in.

The login handler also upgrades a legacy plaintext password after a successful
login as a fallback. The CLI migration is preferred so plaintext values are not
left in the table until individual users next sign in.

## Uploads
Only JPEG, PNG, and WebP images up to 5 MB are accepted. Files receive random
server-generated names. Configure the web server to prevent script execution in
`IMAGES/uploads` as defense in depth.

## Account recovery
The old recovery page displayed stored passwords. It has been replaced with a
message directing users to the administrator. A real reset flow requires a
verified email-delivery configuration, single-use expiring tokens, rate limiting,
and audit logging; do not reintroduce password disclosure.

## Important
The application still needs a production review of every legacy CRUD and search
endpoint, HTTPS enforcement at the reverse proxy, backup/restore testing, and
role/permission design before deployment with real personal data.
