# User Guide — Restaurant IMP (Detailed)

## 1. Getting Started

### 1.1 Sign Up & First Login
1. Open `/register` and create an account (name, email, password).
2. Verify your email via the link sent (check spam if missing).
3. A trial restaurant is created automatically with a 14-day trial.
4. Log in at `/login`. You land on `/admin` (Dashboard).

### 1.2 Settings (Restaurant Profile)
Navigate to `/admin/settings`. Configure:
- **Restaurant name**, **Currency** (ISO 4217, e.g. INR), **Timezone**.
- **Tax mode** (none / VAT / GST intra / GST inter) and **Tax rate %**.
- **GSTIN** (15-digit, for GSTR-1 export).
- **UPI ID (VPA)** + **Payee name** (shown on receipt QR).
- **Receipt address / phone / footer**.
- **WhatsApp number** (enables "Order on WhatsApp" button).
- **Features toggles**: online ordering, require shift, recipe deduction, low-stock WhatsApp digest.
- **Delivery fee**, **Loyalty points per ₹100**, **Paise off per redeemed point**.

Click **Save settings**. Changes apply immediately.

### 1.3 Users & Roles
`/admin/users` (owner/manager only):
- **Add user**: name, email, password, role.
- **Roles**: Owner (full), Manager (manage menu/users/settings), Cashier (POS/orders/settle), Waiter (POS), Kitchen (KDS).
- Change role or delete user.
- Platform admins are separate (`is_platform_admin`).

### 1.4 Branches
A default branch ("Main branch") is created automatically with each restaurant. All data (orders, menu, inventory) is scoped to the restaurant + branch. Branch switching/management is not exposed in the UI currently.

## 2. Menu Management

### 2.1 Categories
`/admin/menu` → "Add category" (collapsible panel). Rename or delete (items become uncategorized).

### 2.2 Menu Items
"Add menu item": name, description, image (JPG/PNG/WebP, max 2MB), price, category. Toggle available/sold-out per item. Edit inline (image replace/remove). Delete removes image.

### 2.3 Modifiers
Modifier groups (e.g. "Size", "Toppings") with options (name + price). Attach groups to items. Min/max select enforced at POS.

### 2.4 CSV Import/Export
- **Export items CSV**: downloads `menu-items-{id}-{timestamp}.csv` (Name, Description, Price, Category, Available, Sold Out).
- **Import items CSV**: upload CSV with same columns. Category matched by name (must exist). Rows missing name or non-numeric price are skipped. Available/Sold Out accept 1/0/true/false/yes/no.

## 3. POS (Point of Sale)

`/admin/pos`:
1. Select table (optional), customer (optional, with loyalty).
2. Add items; adjust qty; add modifiers.
3. Apply discount, set payment method (cash/UPI/card) or split payments.
4. Submit → order created, stock deducted (if recipe deduction enabled), loyalty points awarded on completion.
5. Print receipt or PDF (`/admin/orders/{id}/receipt`, `/receipt/pdf`).

**Require shift**: if enabled in Settings, an open shift is mandatory before POS orders.

## 4. Kitchen Display (KDS)

`/admin/kitchen`:
- Three columns: Pending, Preparing, Ready (Served/Completed hidden).
- Each card shows code, type, table, customer, items, elapsed time (red if ≥15 min).
- **Drag-and-drop** a card between columns to change status (or use status buttons).
- Click a card to open detail modal with status change buttons.
- Auto-refreshes every 2s; beep on new orders; mute toggle.
- "Open in new window" for a dedicated KDS screen.

## 5. Orders

`/admin/orders`:
- Filter by status, payment status, date range.
- Open order (`/admin/orders/{id}`): view items, payments, timeline.
- Actions: change status, edit items, settle (cash/UPI/card or split), refund, print receipt/PDF.

## 6. Inventory

### 6.1 Menu Item Stock
`/admin/inventory` — set quantity & reorder point per item. Low-stock items highlighted.

### 6.2 Raw Ingredients
`/admin/inventory/raw` — name, unit, quantity, reorder point. Used by recipes.

### 6.3 Recipes
`/admin/recipes` — link a menu item to raw ingredients with quantities. When "recipe deduction" is enabled, completing an order deducts ingredients.

## 7. Customers & Loyalty

`/admin/customers`:
- Add customer (name, phone, email, address, notes).
- Search by name/phone.
- View customer (`/admin/customers/{id}`): orders + loyalty transactions.
- **Export CSV** / **Import CSV** (columns: Name, Phone, Email, Address, Notes).

Loyalty: points per ₹100 spent (Settings). Redeem points for discount at POS.

## 8. Reservations & Tables

### 8.1 Dining Tables
`/admin/tables` — add/edit/delete tables (name, capacity, active). Floor view at `/admin/tables/floor`.

### 8.2 Reservations
`/admin/reservations` — create reservation (customer, table, party size, time). Actions: seat, complete, cancel.

## 9. Staff & Shifts

### 9.1 Attendance
`/admin/staff/attendance` — clock in/out per staff member.

### 9.2 Shifts
`/admin/shifts` — open shift (starting cash), close shift (counted cash), record cash in/out transactions. Shift reconciliation report available.

## 10. Expenses & Purchases

`/admin/expenses` — record expenses (date, amount, category, notes) and purchases (supplier, items, total). Feeds profit calculation in reports.

## 11. Reports

`/admin/reports`:
- Date range filter.
- Summary: orders, completed, cancelled, gross sales, discounts, tax, collected, due, cash/UPI/card, refunds, expenses, purchases, profit, avg ticket.
- Top 10 items by revenue, category revenue chart.
- Hourly heatmap, staff performance.
- Export: sales CSV, GSTR-1 CSV (GST-compliant invoice rows).

## 12. QR Menu & Guest Ordering

- `/admin/qr-menu` — customize table numbers, view/print QR codes, download PDF.
- Customers scan QR → `/guest/order/{restaurant}/{table}` → browse menu, add to cart, place order (takeaway/dine-in).
- Guest orders appear in POS/KDS.

## 13. Online Ordering

Enable in Settings. Customers order online (takeaway/delivery) with delivery fee. Orders flow into KDS.

## 14. Notifications

Bell icon in header. Unread count badge. Click to view list; mark read individually or all. Notifications for order status changes, low stock, etc.

## 15. Backups

`/admin/backups`:
- **Create backup now** — timestamped DB snapshot (SQLite file copy / MySQL mysqldump).
- Download any backup.
- Schedule via cron: `php artisan db:backup`.

## 16. Compliance (GDPR)

- Audit logs: `/admin/audit-logs` (all actions with before/after).
- Data requests: `/data-requests` — request export/delete of personal data.
- Consent & privacy policy pages.

## 17. Platform Admin (platform admins only)

`/platform`:
- Dashboard, restaurants list, plans, subscriptions.
- Manage restaurant status, plan assignments.

## 18. Troubleshooting

- **"Unable to locate file in Vite manifest"**: run `npm run build`.
- **Stale UI after deploy**: hard refresh (Ctrl+Shift+R); unregister old service worker (DevTools → Application → Service Workers).
- **Jobs not processing**: ensure `php artisan queue:work` running with supervisor.
- **Emails not sending**: set `MAIL_MAILER=smtp` with valid credentials.
- **Pending migrations**: `php artisan migrate`.
- **Permission errors**: ensure role has access; check middleware.
