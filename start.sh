#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

if [ -f .env ]; then
    set -a
    # shellcheck disable=SC1091
    . ./.env
    set +a
fi

PORT="${PORT:-3000}"

if [ -n "${PHP_BIN:-}" ]; then
    PHP="$PHP_BIN"
elif [ -x ".devtools/php" ]; then
    PHP="$PWD/.devtools/php"
elif command -v php >/dev/null 2>&1; then
    PHP="$(command -v php)"
else
    echo "PHP is not installed on this server. Install PHP 7.4 or newer, then run this script again." >&2
    exit 1
fi

if ! "$PHP" -r 'exit(version_compare(PHP_VERSION, "7.0.0", "<") ? 1 : 0);'; then
    echo "PHP 7.0 or newer is required. Found: $("$PHP" -r 'echo PHP_VERSION;')" >&2
    exit 1
fi

if ! "$PHP" -m | grep -qi '^pdo_mysql$'; then
    echo "The PHP extension pdo_mysql is missing. Install it, then run this script again." >&2
    exit 1
fi

export VOID_LOCAL_DEV="${VOID_LOCAL_DEV:-1}"
export VOID_DB_HOST="${VOID_DB_HOST:-127.0.0.1}"
export VOID_DB_PORT="${VOID_DB_PORT:-3306}"
export VOID_DB_NAME="${VOID_DB_NAME:-limbodb}"
export VOID_DB_USER="${VOID_DB_USER:-voidrev}"
export VOID_DB_PASSWORD="${VOID_DB_PASSWORD:-voidrev-local-change-me}"

if ! "$PHP" install.php; then
    echo "Could not connect to the database or create the tables." >&2
    echo "Copy .env.example to .env, set your MySQL host, user, password, and database name, then run this script again." >&2
    exit 1
fi

echo "Void is starting at http://localhost:$PORT"
exec "$PHP" -S "0.0.0.0:$PORT" router.php
