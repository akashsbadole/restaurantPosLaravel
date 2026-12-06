# Run the full Playwright E2E suite against a dedicated seeded E2E database.
# Usage: powershell -ExecutionPolicy Bypass -File tests/e2e/run.ps1
$ErrorActionPreference = "Stop"

$skill = "C:\Users\akash\.kilo\skills\webapp-testing"
$env:APP_ENV = "e2e"
$env:PHP_CLI_SERVER_WORKERS = "4"

# Ensure the E2E database is migrated + seeded and assets are built.
php artisan key:generate --env=e2e --force
php artisan migrate:fresh --seed --env=e2e --force
php tests/e2e/prepare_demo.php
npm run build

python "$skill\scripts\with_server.py" --server "php artisan serve --port=8010 --env=e2e --no-reload" --port 8010 -- python tests/e2e/run_all.py