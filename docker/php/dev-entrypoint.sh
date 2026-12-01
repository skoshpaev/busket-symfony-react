#!/bin/sh
set -eu

lock_hash="$(sha256sum /var/www/backend/composer.lock | cut -d ' ' -f 1)"
installed_lock=/var/www/backend/vendor/.composer-lock-hash

if [ ! -f /var/www/backend/vendor/autoload.php ] || [ ! -f "$installed_lock" ] || [ "$(cat "$installed_lock" 2>/dev/null || true)" != "$lock_hash" ]; then
    composer install --working-dir=/var/www/backend --prefer-dist --no-interaction --no-scripts
    printf '%s\n' "$lock_hash" > "$installed_lock"
fi

mkdir -p "${UPLOAD_DIR:-/var/www/uploads}"
exec "$@"
