#!/usr/bin/env bash
set -euo pipefail

fail() {
  printf 'FAIL: %s\n' "$1" >&2
  exit 1
}

grep -Fq 'password_hash(' creation.php || fail "registration must hash passwords"
grep -Fq 'password_verify(' login.php || fail "login must verify password hashes"
grep -Fq 'prepare(' login.php || fail "login must use a prepared statement"
grep -Fq 'prepare(' creation.php || fail "registration must use a prepared statement"
grep -Fq 'prepare(' Modifier.php || fail "profile update must use a prepared statement"
grep -Fq 'app_require_admin' Ajouter.php || fail "vehicle insertion must require the configured admin account"
grep -Fq 'app_verify_csrf_token' Ajouter.php || fail "vehicle insertion must validate CSRF"
grep -Fq 'prepare(' Ajouter.php || fail "vehicle insertion must use a prepared statement"
grep -Fq 'app_verify_csrf_token' Supprimer.php || fail "account deletion must validate CSRF"
grep -Fq 'app_verify_csrf_token' creation.php || fail "registration must validate CSRF"
grep -Fq 'app_verify_csrf_token' Modifier.php || fail "profile update must validate CSRF"
grep -Fq 'app_require_login' tableaubord.php || fail "profile dashboard must require login"
grep -Fq 'app_require_login' Modifier.php || fail "profile update must require login"
grep -Fq 'app_require_login' Supprimer.php || fail "account deletion must require login"

if grep -Fq 'PASSWORD_PERSONNE' oublie.php; then
  fail "forgot-password page must not read or disclose stored passwords"
fi

if grep -Eq 'GMAIL_PERSONNE|TEL_PERSONNE' index.php; then
  fail "public directory must not expose email addresses or phone numbers"
fi

if grep -Eq 'mysqli_query\([^;]*\$_(GET|POST)' login.php creation.php Modifier.php Supprimer.php; then
  fail "legacy request-to-SQL concatenation detected"
fi

if grep -Fq 'move_uploaded_file' Ajouter.php creation.php Modifier.php; then
  fail "uploads must use the validated image helper, not raw move_uploaded_file"
fi

grep -Fq 'Require all denied' IMAGES/uploads/.htaccess || fail "uploads directory must deny script execution"

printf 'PASS: security smoke checks completed.\n'
