#!/usr/bin/env bash
# Run the full Playwright E2E suite against a dedicated seeded E2E database.
set -e

SKILL="${SKILL_DIR:-$HOME/.kilo/skills/webapp-testing}"
export APP_ENV=e2e
export PHP_CLI_SERVER_WORKERS=4

php artisan key:generate --env=e2e --force
php artisan migrate:fresh --seed --env=e2e --force
php tests/e2e/prepare_demo.php
npm run build

python "$SKILL/scripts/with_server.py" \
  --server "php artisan serve --port=8010 --env=e2e --no-reload" --port 8010 \
  -- python tests/e2e/run_all.py