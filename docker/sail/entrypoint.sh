#!/usr/bin/env bash
set -Eeuo pipefail

php -r 'if (PHP_VERSION_ID < 80512) { fwrite(STDERR, "Sail requires PHP 8.5.12 or newer to serve requests.\n"); exit(1); }'
exec start-container "$@"
