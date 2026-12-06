# Developer Documentation — Restaurant IMP (Detailed)

## 1. Stack & Versions

- PHP 8.3, Laravel 11
- DB: SQLite (dev/test) / MySQL 8 (prod)
- Cache/Queue/Session: Redis (prod), array/database (dev)
- Frontend: Vite 8, Tailwind CSS v4, Alpine.js 3.4
- Testing: PHPUnit 11, Laravel Pint
- Optional: Laravel Boost (MCP), Telescope (disabled in prod)

## 2. Local Setup

```bash
git clone <repo> && cd restaurentIMP
composer install
cp .env.example .env
php artisan key:generate
# Edit .env: DB_CONNECTION=sqlite (default) or mysql
php artisan migrate --seed
npm install
npm run build          # or npm run dev for HMR
php artisan serve       # http://localhost:8000
```

Default seeded users (password `password`):
- manager@example.com, cashier@example.com, waiter@example.com, kitchen@example.com, test@example.com

Run tests: `php artisan test --compact`
Format: `vendor/bin/pint --dirty --format agent`
Lint (static): `php artisan test --compact` (includes type checks via PHPUnit).

## 3. Project Structure

```
app/
  Console/Commands/      db:backup, low-stock:digest
  Enums/                 OrderStatus, InventoryStatus, RestaurantRole
  Http/Controllers/
    Admin/               feature controllers (auth + restaurant.member + branch)
    Platform/            platform admin
    Billing/             checkout, plans, webhooks
    Auth/                Breeze auth controllers
  Models/                Eloquent models (#[Fillable], casts, relations)
  Services/              BillingService, WhatsApp, etc.
  Support/               CurrentRestaurant, BelongsToRestaurant
resources/
  views/admin/           Blade views (Alpine for interactivity)
  views/layouts/         admin, app, guest, sidebar
  js/app.js              Alpine bootstrap + AJAX
public/
  sw.js                  service worker
  js/pwa.js              offline POS queue
routes/
  web.php, admin.php, platform.php, billing.php, auth.php, console.php
database/
  migrations/            43 migrations
  seeders/               PlanSeeder, etc.
tests/
  Feature/, Feature/Admin/, Unit/
```

## 4. Multi-Tenancy

- `Restaurant` and `Branch` models. `BelongsToRestaurant` trait adds `restaurant_id` scoping. A default branch is auto-created with each restaurant; no branch management UI exists yet.
- `CurrentRestaurant` support resolves the active restaurant/branch from session (`current_restaurant_id`, `current_branch_id`).
- All admin controllers use `$this->current->restaurant()` and scope queries: `$restaurant->customers()`, `$restaurant->orders()`, etc.
- Middleware: `auth`, `restaurant.member`, `branch`. Role checks via `role:owner,manager`.
- Cross-tenant access returns 404 (never leak existence).

## 5. Order Status State Machine

`App\Enums\OrderStatus`:
- States: Pending → Preparing → Ready → Served → Completed (or Cancelled from Pending/Preparing/Ready).
- `transitions()` returns allowed next states; `canTransitionTo()` validates.
- Same-status transitions are idempotent (return 200, no DB write).
- `OrderController::updateStatus` handles inventory restore on cancel, loyalty award on complete, audit log, notifications.

## 6. Money & Units

- All monetary values stored in **paise** (integer). Display with `/100`.
- Quantities: integers for stock; prices may have 2 decimals (stored as paise via `round(price * 100)`).

## 7. Audit Logging

`AuditLog::record(action, model, description, before, after)` — records restaurant_id, user_id, auditable polymorphic, IP, user agent. Used in customers, orders, settings, users, etc.

## 8. API / AJAX Conventions

- Controllers return `JsonResponse|RedirectResponse` based on `$request->expectsJson()`.
- AJAX forms use `data-ajax` attribute; `resources/js/ajax.js` intercepts and shows toast.
- Validation errors return 422 JSON `{message, errors}` or redirect with session errors.
- CSRF token in meta tag + `X-CSRF-TOKEN` header.

## 9. Service Worker

- `public/sw.js`: cache-first ONLY for static asset prefixes (`/build/`, `/js/`, `/css/`, `/images/`, `/icons/`, `/storage/menu-items/`).
- Dynamic/API requests always network, never cached.
- Navigation: network-first with offline fallback to `/`.
- Bump `CACHE` version string when changing strategy (purges old caches on activate).

## 10. Database Schema (key tables)

- `users`, `restaurants`, `branches`, `restaurant_user` (pivot with role).
- `menu_categories`, `menu_items`, `modifier_groups`, `modifier_options`, `menu_item_modifier_group`.
- `orders`, `order_items`, `order_item_modifiers`, `order_payments`.
- `customers`, `loyalty_transactions`.
- `dining_tables`, `reservations`.
- `inventories`, `raw_ingredients`, `recipe_items`.
- `shifts`, `shift_transactions`, `staff_attendances`.
- `expenses`, `purchases`.
- `payments`, `subscriptions`, `plans`, `webhook_events`.
- `settings` (key/value per restaurant).
- `audit_logs`, `notifications`, `data_requests`, `compliance_records`.
- `jobs`, `cache`, `sessions`.

## 11. Adding a Feature (step-by-step)

1. **Migration**: `php artisan make:migration create_x_table --no-interaction`. Add `restaurant_id` FK + index.
2. **Model**: `php artisan make:model X`. Add `#[Fillable([...])]`, casts, relations, `BelongsToRestaurant` trait.
3. **Controller**: `php artisan make:controller Admin/XController`. Inject `CurrentRestaurant`. Scope all queries. Validate. Audit log.
4. **Route**: add to `routes/admin.php` inside middleware group.
5. **View**: follow `glass-card`, `glass-table`, `x-primary-button` patterns. Use `data-ajax` for forms.
6. **Test**: `php artisan make:test --phpunit XTest`. Use `InteractsWithRestaurants`, `RefreshDatabase`, `seedPlans()`. Cover happy path, validation, auth, cross-tenant isolation.
7. **Format**: `vendor/bin/pint --dirty --format agent`.
8. **Verify**: `php artisan test --compact --filter=XTest`.

## 12. Testing Guide

- Tests use in-memory SQLite (`DB_DATABASE=:memory:`).
- `InteractsWithRestaurants` trait provides `createOwnerWithRestaurant()` and `actingAsMember()`.
- Seed plans in setUp: `$this->seedPlans()`.
- Cross-tenant tests: create two owners, assert isolation (404 on other's resource).
- Run specific: `php artisan test --compact --filter=CustomerTest`.
- Full suite: `php artisan test --compact`.

## 13. Backup & Restore

- Command: `php artisan db:backup [--path=backups]`.
- SQLite: file copy. MySQL: `mysqldump` with `--single-transaction --quick`.
- UI: `/admin/backups` (create + download). Path traversal protected.
- Schedule via cron for daily backups. Test restore on staging.

## 14. Queue & Scheduler

- Queue driver: database (dev) / redis (prod). Run worker: `php artisan queue:work --sleep=3 --tries=3`.
- Supervisor config required in prod.
- Scheduler: `php artisan schedule:run` via cron every minute. Commands: `low-stock:digest`.

## 15. Environment Variables (production)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
MAIL_MAILER=smtp
MAIL_HOST=...
REDIS_HOST=...
```

## 16. Deployment Checklist

1. `composer install --no-dev --optimize-autoloader`
2. `php artisan migrate --force`
3. `php artisan config:cache && route:cache && view:cache && event:cache`
4. `npm run build`
5. Set up queue worker (supervisor) and cron (`schedule:run`).
6. Configure backups cron.
7. Verify `/admin/backups` creates a downloadable snapshot.
8. Hard-refresh browsers to activate new service worker.

## 17. Troubleshooting

- **Vite manifest error**: `npm run build`.
- **Stale UI**: hard refresh; unregister old SW (DevTools → Application → SW).
- **Jobs not running**: check queue worker process; `php artisan queue:failed`.
- **Emails not sending**: verify `MAIL_*` config; check `storage/logs/laravel.log`.
- **Migration errors**: `php artisan migrate:status`; check FK constraints.
- **Permission denied**: verify role middleware; check `restaurant_user` pivot.
- **N+1 queries**: use `with()`; check Laravel Debugbar/Telescope in dev.
- **Tests failing on fresh clone**: ensure `php artisan migrate` ran; check `.env.testing`.

## 18. Useful Commands

```bash
php artisan route:list --name=admin
php artisan migrate:status
php artisan tinker
php artisan db:backup
php artisan low-stock:digest
php artisan queue:work
php artisan schedule:run
php artisan view:clear
php artisan config:clear
vendor/bin/pint --dirty --format agent
```
