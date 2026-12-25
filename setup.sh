#!/usr/bin/env bash
set -Eeuo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

usage() {
    printf 'Usage: ./setup.sh [sail|native]\n'
}

mode="${1:-}"
if [[ -z "$mode" && -t 0 ]]; then
    printf 'Choose setup mode [sail/native]: '
    read -r mode
fi
if [[ "$mode" != sail && "$mode" != native || $# -gt 1 ]]; then
    usage >&2
    exit 2
fi

for command in composer php; do
    if ! command -v "$command" >/dev/null 2>&1; then
        printf '%s is required on the host to bootstrap Sail.\n' "$command" >&2
        exit 1
    fi
done
if [[ "$mode" == sail ]]; then
    command -v docker >/dev/null 2>&1 || { echo 'Docker is required for Sail.' >&2; exit 1; }
else
    command -v pnpm >/dev/null 2>&1 || { echo 'Node.js and pnpm are required for native setup (install pnpm with: corepack enable pnpm).' >&2; exit 1; }
fi

if [[ ! -f .env ]]; then
    cp .env.example .env
    echo 'Created .env from .env.example.'
fi

if [[ "$mode" == native || ! -f vendor/autoload.php || ! -f vendor/bin/sail ]]; then
    echo 'Installing PHP dependencies on the host (Sail bootstrap when needed)...'
    composer install --no-interaction
fi

if [[ "$mode" == sail ]]; then
    chmod u+x vendor/bin/sail vendor/laravel/sail/bin/sail
    sail=(./vendor/bin/sail)
    echo 'Building and starting Sail...'
    "${sail[@]}" up -d --build --wait
    "${sail[@]}" composer install --no-interaction
    if ! grep -Eq '^APP_KEY=.+$' .env; then
        "${sail[@]}" artisan key:generate --force
        "${sail[@]}" up -d --force-recreate --wait
    fi
    "${sail[@]}" artisan migrate --force
    "${sail[@]}" artisan db:seed --force
    "${sail[@]}" pnpm install --frozen-lockfile
    "${sail[@]}" pnpm run typecheck
    "${sail[@]}" pnpm run build
    app_port="$(docker compose port laravel.test 80 | awk -F: '{print $NF}')"
    mailpit_port="$(docker compose port mailpit 8025 | awk -F: '{print $NF}')"
    printf '\nSail ready: http://localhost:%s (Mailpit: http://localhost:%s)\n' "$app_port" "$mailpit_port"
    echo 'Start Vite hot reload with: ./vendor/bin/sail pnpm run dev'
else
    if ! grep -Eq '^APP_KEY=.+$' .env; then
        php artisan key:generate --force
    fi
    if grep -Eq '^DB_CONNECTION=sqlite$' .env && [[ ! -f database/database.sqlite ]]; then
        touch database/database.sqlite
    fi
    php artisan migrate --force
    php artisan db:seed --force
    pnpm install --frozen-lockfile
    pnpm run typecheck
    pnpm run build
    echo 'Native setup ready. Start the application with: composer dev'
fi
