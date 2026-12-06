# Production Deployment Readiness Plan

## Current State (verified this session)

- **Tests**: 402/402 passing (1101 assertions), 100% green.
- **Browser smoke**: all 19 admin pages load with zero console errors after fixes.
- **Bugs fixed**: KDS service-worker cache, KDS drag race, QR sidebar Alpine error, idempotent order status, backup download, CSV import/export.
- **Docs**: `docs/USER_GUIDE.md` and `docs/DEVELOPER.md` written.

## Blockers (must fix before production)

1. **APP_ENV=local, APP_DEBUG=true** — set `APP_ENV=production`, `APP_DEBUG=false` in `.env`.
2. **MAIL_MAILER=log** — emails (password reset, verification) only go to log. Set `MAIL_MAILER=smtp` with real credentials.
3. **QUEUE_CONNECTION=database, CACHE_STORE=database** — user will use Redis. Set `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, configure `REDIS_HOST`.
4. **No queue worker running** — jobs (webhooks, notifications, low-stock digest) never process. Set up supervisor/systemd for `php artisan queue:work`.
5. **No scheduler** — recurring tasks (low-stock digest) never run. Add cron `php artisan schedule:run` every minute.
6. **No DB backup cron** — `db:backup` exists but not scheduled. Add daily cron.
7. **No restore drill** — backup/restore untested on MySQL (only sqlite in CI).

## Non-Blockers (recommended)

- Run `php artisan config:cache && route:cache && view:cache && event:cache` after config changes.
- `npm run build` for production assets.
- Hard-refresh browsers once to activate new service worker (`appixen-shell-v2`).
- Load-test top endpoints (k6/ab) — not done.
- Verify MySQL `db:backup` path manually (mysqldump available in prod).
- Set `APP_URL` to production domain, trusted proxies, HTTPS.

## Deployment Steps (ordered)

1. Set production env vars (APP_ENV, APP_DEBUG, DB, Redis, Mail, APP_URL).
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan migrate --force`
4. `php artisan config:cache && route:cache && view:cache && event:cache`
5. `npm run build`
6. Start queue worker (supervisor) + cron (schedule:run + db:backup).
7. Smoke test: login, POS order, KDS drag, reports export, backup download, CSV import.
8. Hard-refresh browser; verify no stale SW.

## Validation

- `php artisan test --compact` → 0 failures (already green).
- `vendor/bin/pint --dirty --format agent` → no changes.
- Browser smoke: no console errors on all admin pages.
- `php artisan db:backup` creates downloadable snapshot.

## Out of Scope

- New features.
- Load/performance testing.
- Multi-branch management UI (not built; auto-created default branch only).

## Open Questions

- Is MySQL the production DB? (backup command supports it; needs manual verification.)
- Is a load balancer / multiple server instances planned? (affects session/cache driver choice — Redis recommended.)