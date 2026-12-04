# Appixen POS - Restaurant & Cafe Point of Sale

Appixen POS is a complete restaurant and cafe point-of-sale platform built with Laravel. It covers the full order lifecycle: POS billing, kitchen display, QR menu & guest ordering, inventory tracking, reports, staff roles, subscriptions, and more — all with no platform fees.

## Screenshots

### Guest QR Menu & Ordering
![Guest POS / QR Menu](appixenPos.png)

### Admin Dashboard & Kitchen
![Admin / Kitchen](appixen-pos-admin.png)

## Features

### Point of Sale (POS)
- Create orders for dine-in, takeaway, and delivery
- Category-based menu browsing with add-to-cart
- Discounts and tax (inclusive / exclusive modes)
- GST breakdown: CGST, SGST, IGST, VAT
- Instant order creation with order codes and invoice numbers
- UPI QR code on receipts for customer payment
- Printable HTML and PDF receipts

### Menu Management
- Menu categories and items with name, description, price, and sort order
- Toggle item availability (available / sold out)
- Plan-based menu item limits
- Uncategorized ("Other items") support

### Kitchen Display System (KDS)
- Live board with Pending, Preparing, and Ready columns
- Auto-refresh polling with live status indicator
- Order items, table number, and customer name per ticket
- Status transitions with validation (Pending → Preparing → Ready → Served → Completed)
- Cancel orders from the kitchen board

### Orders
- Order list with status and type filtering
- Order details with full line-item breakdown
- Order status flow with member notifications
- Receipt and PDF receipt download per order

### QR Menu & Guest Ordering
- Configure table numbers and generate per-table QR codes (SVG)
- Download PDF sheet of all table QR codes
- Public guest menu per table (`/menu/{restaurant}/{table}`)
- Guest places order → confirmation page → kitchen is notified

### Inventory
- Stock quantity, reorder point, and max stock per menu item
- Stock status: In Stock, Low Stock, Out of Stock
- Low-stock tracking for reordering

### Reports & Sales Insights
- Daily, weekly, and monthly sales summaries
- Top-selling menu items by revenue
- Revenue by category
- Sales chart API for dashboard visualizations

### Staff & Roles
- Staff user management with roles (owner, manager)
- Role-based access to settings, users, and menu changes
- Staff attendance tracking

### Restaurant Settings
- Restaurant name, currency, timezone
- GST / tax mode and tax rate
- GSTIN, UPI ID and UPI name
- Receipt address, phone, and footer text
- WhatsApp number

### Tables & Branches
- Dining table management (create, update, delete)
- Branch support for multi-location restaurants

### Billing & Subscriptions
- Pricing page with plan comparison
- Subscription checkout (Razorpay / Paytm) with fake-pay for testing
- Webhook handling for payment events
- Subscription extensions and trial management
- Platform admin: manage restaurants, subscriptions, and plans; impersonate restaurants; extend trials

### Authentication & Compliance
- Register, login, email verification, password reset
- User profiles and data export/delete requests (GDPR-style)
- Legal pages: privacy, terms, cookies, compliance, processors, security, IP
- Contact form

## Tech Stack

- **Framework**: Laravel 13 (PHP 8.3)
- **Frontend**: Blade, Tailwind CSS, Vite, vanilla JavaScript (Alpine-style interactivity)
- **PDF**: Dompdf (receipts, QR code sheets)
- **QR Codes**: simple-qrcode
- **Payments**: Razorpay, Paytm
- **Testing**: PHPUnit

## Installation

```bash
# Clone the repository
git clone <repo-url>
cd restaurentIMP

# Install PHP dependencies
composer install

# Install JS dependencies
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Database
php artisan migrate --force
php artisan db:seed --force   # optional, if seeders exist

# Build frontend assets
npm run build

# Serve locally
php artisan serve
```

Visit `http://localhost:8000` to open the app.

### Available Artisan entry points

```bash
php artisan route:list        # inspect all routes
php artisan config:show app.name
php artisan test              # run the test suite
```

## Project Structure

```
routes/
  web.php             - Public, guest, auth, billing, admin, platform routes
  admin.php           - Restaurant admin routes (POS, kitchen, orders, menu, etc.)
  platform.php        - Platform admin routes (restaurants, subscriptions, plans)
  billing.php         - Checkout and webhook routes
  auth.php            - Authentication routes
app/Http/Controllers/
  Admin/              - Restaurant admin controllers
  Platform/           - Platform admin controllers
  Billing/            - Checkout and webhook controllers
  Pages/              - Public pages (pricing)
app/Models/           - Eloquent models (Order, MenuItem, Restaurant, etc.)
app/Enums/            - OrderStatus, OrderType, InventoryStatus, RestaurantRole
resources/views/
  admin/              - Admin Blade views
  platform/           - Platform Blade views
  guest/              - Guest QR menu views
  layouts/            - Blade layouts
```

## License

MIT License.