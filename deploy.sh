#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
export APP_SERVICE=app

release_directory="${1:?Usage: deploy.sh RELEASE_DIRECTORY}"
test -s "$release_directory/public/build/manifest.json" || { echo "Frontend build is missing" >&2; exit 1; }
test -s "$release_directory/bootstrap/ssr/app.js" || { echo "SSR build is missing" >&2; exit 1; }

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

./vendor/bin/sail up -d --no-deps --force-recreate --wait ssr
./vendor/bin/sail restart app horizon reverb
./vendor/bin/sail up -d --no-deps --force-recreate mcp nginx pulse
./vendor/bin/sail up -d --no-deps scheduler
./vendor/bin/sail artisan up
trap - EXIT
rm -rf -- "$release_directory"
