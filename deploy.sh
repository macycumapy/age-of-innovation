#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
export APP_SERVICE=app

release_directory="${1:?Usage: deploy.sh RELEASE_DIRECTORY}"
test -s "$release_directory/public/build/manifest.json" || { echo "Frontend build is missing" >&2; exit 1; }
test -s "$release_directory/bootstrap/ssr/app.js" || { echo "SSR build is missing" >&2; exit 1; }

if docker compose version >/dev/null 2>&1; then
    compose=(docker compose)
elif docker-compose version >/dev/null 2>&1; then
    compose=(docker-compose)
else
    echo "Docker Compose is not available in this SSH session" >&2
    exit 1
fi

wait_for_healthy() {
    local service="$1"
    local container status attempt
    container=$("${compose[@]}" ps -q "$service")

    if [[ -n "$container" ]]; then
        for ((attempt = 0; attempt < 30; attempt++)); do
            status=$(docker inspect --format '{{.State.Health.Status}}' "$container") || return 1
            case "$status" in
                healthy) return 0 ;;
                unhealthy) break ;;
            esac
            sleep 2
        done
    fi

    echo "$service did not become healthy during deployment" >&2
    return 1
}

"${compose[@]}" up -d --no-build mysql redis app
wait_for_healthy redis
if ! "${compose[@]}" exec -T mysql mysqladmin --protocol=TCP --host=127.0.0.1 --connect-timeout=2 --wait=15 --silent ping; then
    echo "MySQL did not become ready for deployment" >&2
    exit 1
fi

./vendor/bin/sail exec -T --user root app chown -R sail:sail vendor bootstrap/cache storage
./vendor/bin/sail composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
./vendor/bin/sail artisan down --retry=60
trap './vendor/bin/sail artisan up' EXIT

./vendor/bin/sail artisan migrate --seed --force --no-interaction
./vendor/bin/sail artisan optimize:clear --no-interaction

# Keep old hashed assets available to pages opened before the deployment.
mkdir -p public/build
cp -a "$release_directory/public/build/." public/build/
mkdir -p bootstrap/ssr
cp -a "$release_directory/bootstrap/ssr/." bootstrap/ssr/
rm -f public/hot

"${compose[@]}" up -d --no-deps --force-recreate ssr
wait_for_healthy ssr
./vendor/bin/sail restart app
./vendor/bin/sail up -d --no-deps --force-recreate horizon reverb mcp nginx pulse
./vendor/bin/sail artisan up
trap - EXIT
rm -rf -- "$release_directory"
