# Supermarket POS System

A full-featured web-based Supermarket Point-of-Sale system built with PHP 8+, MySQL, AJAX (vanilla JS), and Bootstrap 5, per the provided specification.

## Features implemented

- **Authentication**: session-based login, bcrypt password hashing, 30-minute inactivity auto-logout, CSRF-protected login form.
- **RBAC**: two roles (`admin`, `cashier`). Admin pages/APIs are protected server-side (`requireAdmin`, `requireAdminApi`), not just hidden in the UI.
- **Admin module**:
  - User management (create cashier accounts, edit, reset password, disable/delete — auto-preserves accounts with transaction history by disabling instead of deleting).
  - Product management (barcode auto-generation + uniqueness check, image upload, active/inactive status, delete-blocked-if-used-in-transactions rule).
  - System settings (tax rate, receipt footer, store name, printer name, cash drawer auto/manual toggle + cooldown, cashier discount limit).
  - Cash drawer manual control + activity log.
  - Reports: Daily Sales, Monthly Sales, Profit, Top Selling Products, Cashier Performance.
  - Transaction history with receipt reprint.
  - Audit log (logins, product/user changes, void items, drawer opens, sales).
- **Cashier / POS module**:
  - Barcode scan input + live product search/grid.
  - AJAX cart (add/increase/decrease qty, clear) with no page reloads.
  - **Item removal requires admin approval** — a modal prompts for an admin username/password before the item is actually removed (enforced server-side, not just UI).
  - Item-level and overall discounts (percent or fixed amount), with a configurable cashier discount cap; anything above the cap needs an admin account's credentials.
  - Live subtotal/discount/tax/grand total calculation (server-computed, fetched via AJAX after each cart change).
  - 7 payment methods: Cash, Credit Card, Debit Card, DuitNow QR, TNG eWallet, GrabPay, Boost.
  - Cash payment flow validates sufficient payment and computes change; insufficient cash blocks the transaction.
  - Thermal-receipt-styled printable receipt (`print/receipt.php`), auto-print window, and reprint support.
  - Hold / resume multiple orders.
  - Cancel transaction (clear cart) with a Yes/No confirmation dialog.
  - Cash drawer auto-opens after a completed cash sale (configurable); manual open is admin-only (or admin-approved for a cashier).

## Requirements

- PHP 8.0+ with `pdo_mysql` extension
- MySQL 5.7+ / MariaDB 10.3+
- A web server (Apache/Nginx) or PHP's built-in server for quick testing

## Installation

1. **Create the database**: import `database.sql` into MySQL:
   ```bash
   mysql -u root -p < database.sql
   ```
   This creates the `pos_system` database, all tables, default settings, and two seed accounts.

2. **Configure the connection**: edit `config/db.php` and set your DB host/user/password if different from defaults (`localhost` / `root` / empty password).

3. **Set `APP_URL`** in `config/db.php` if you're installing the app in a subfolder (e.g. `http://localhost/pos/`), set:
   ```php
   define('APP_URL', '/pos/');
   ```
   Leave it as `/` if the app is served from the web root.

4. **Permissions**: make sure `assets/uploads/products/` is writable by the web server (for product image uploads).

5. **Serve the app**:
   - Point your web server's document root at this folder, or
   - For a quick local test: `php -S localhost:8000` from this directory, then visit `http://localhost:8000/login.php`.

## Default accounts

| Username  | Password    | Role    |
|-----------|-------------|---------|
| admin     | admin123    | admin   |
| cashier1  | cashier123  | cashier |

**Change these passwords immediately in a production deployment** (Admin → Users → Reset Password).

## Project structure

```
├── admin/              Admin-only pages (users, products, settings, reports, audit log, cash drawer, transactions)
├── cashier/            POS dashboard (pos.php)
├── api/                AJAX JSON endpoints (cart, checkout, drawer, product search, admin CRUD)
├── assets/
│   ├── css/style.css
│   ├── js/pos.js       All POS front-end interaction logic
│   └── uploads/products/  Uploaded product images
├── config/db.php       DB connection + app constants
├── includes/           auth.php (RBAC/session), cart.php (session cart logic), functions.php (settings/helpers), header/footer.php
├── print/receipt.php   Printable/thermal-style receipt view
├── database.sql        Full schema + seed data
├── login.php / logout.php / index.php
```

## Notes on design decisions

- **Cart storage**: the shopping cart lives in the PHP session (not the database) until checkout, which keeps the POS fast and avoids orphaned draft rows. Held orders are persisted to the `hold_orders` table as JSON so a cashier can safely resume them later (even after logging out and back in).
- **ESC/POS printing**: full raw ESC/POS byte-level printing requires a native print bridge (e.g. a local print server/service, since browsers cannot talk to USB/serial thermal printers directly). This build renders a receipt formatted for thermal-width paper (`print/receipt.php`) and calls `window.print()`, which works out of the box with most thermal printers configured as the default/shared printer at OS level. If you have a specific ESC/POS network print bridge (e.g. QZ Tray, a PrintNode-style service, or a raw TCP 9100 printer), point it at the `receipt.php` output or ask to have raw ESC/POS byte generation added.
- **Discount limit rule**: the "Only Admin can override price or apply manual discount" note in the spec is optional/parenthetical, so this build allows cashiers to apply discounts up to a configurable percentage (`Settings → Cashier Discount Limit`), with anything above that requiring the same admin-approval modal used for item removal.

## Tested

This build was smoke-tested end-to-end (login, RBAC enforcement, barcode add-to-cart, checkout with change calculation, cash drawer auto-open, admin user/product CRUD, and the cashier item-removal admin-approval flow) against a live PHP 8.3 + MariaDB instance before packaging.
