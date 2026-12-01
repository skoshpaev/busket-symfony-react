#!/bin/sh
set -eu

npm_lock_hash="$(sha256sum /app/package-lock.json | cut -d ' ' -f 1)"
installed_lock=/app/node_modules/.package-lock-hash

if [ ! -x /app/node_modules/.bin/vite ] || [ ! -f "$installed_lock" ] || [ "$(cat "$installed_lock" 2>/dev/null || true)" != "$npm_lock_hash" ]; then
    npm ci
    printf '%s\n' "$npm_lock_hash" > "$installed_lock"
fi

exec "$@"
