# Supply Chain Management System (PHP + Cloudflare D1 + Render Docker)

A full-stack **Supply Chain Management System** for bakery products built with **PHP 8.2**, **Cloudflare D1 (SQLite)** over REST API, and **Docker on Render**. It provides dedicated portals for **Admin**, **Manufacturer**, and **Retailer** roles to manage areas, units, categories, products, stock levels, distributors, orders, and invoices.

---

## Features

- **Role-Based Portals**:
  - **Admin**: Manage retailers, manufacturers, distributors, products, categories, units, service areas, orders, and invoices.
  - **Manufacturer**: Manage products, stock quantities, categories, units, review/confirm retailer orders (with atomic stock deduction), and generate printable sales invoices.
  - **Retailer**: Browse product catalog, place orders with live total calculation and server-side validation, track approval/delivery status, and view/print invoices.
- **Cloudflare D1 (SQLite) Integration**:
  - Parameterized `?` query bindings via `includes/D1Client.php`.
  - Atomic batch execution (`batch()`) for order creation, order confirmation + stock deduction, and invoice generation.
  - Automatic cURL primary transport with TLS `file_get_contents` stream fallback.
- **Security Hardening**:
  - Passwords hashed with `password_hash(..., PASSWORD_BCRYPT)` and verified via `password_verify()`.
  - Strict server-side role authorization on all pages and AJAX endpoints (`requireRole()`, `requireAjaxRole()`).
  - Ownership checks on retailer order/invoice detail views (IDOR protection).
  - CSRF tokens on all forms, `htmlspecialchars` output escaping (`e()`), secure proxy-aware session cookies (`HttpOnly`, `SameSite=Lax`, HTTPS `Secure`), and `.htaccess` protection for `.env`, `schema.sql`, and `includes/`.

---

## Seeded Demo Credentials

| Role | Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` |
| **Manufacturer** | `suresh` | `suresh123` |
| **Manufacturer** | `ankit` | `ankit123` |
| **Retailer** | `altaf` | `altaf123` |
| **Retailer** | `nayan` | `nayan123` |

> All passwords can be changed inside each role's **Change Password** page.

---

## Project Structure

```text
.
├── admin/                  # Admin portal pages & assets
├── manufacturer/           # Manufacturer portal pages & assets
├── retailer/               # Retailer portal pages, JS & AJAX endpoints
├── includes/
│   ├── env.php             # .env loader (non-overwriting for Render env vars)
│   ├── D1Client.php        # Cloudflare D1 REST API (/query) client
│   ├── security.php        # Secure sessions, CSRF, escaping, RBAC helpers
│   ├── config.php          # App bootstrap & D1 client initialization
│   ├── validate_data.php   # Input validation helpers
│   └── *.inc.php / *.css   # Shared layout & styles
├── images/                 # UI icons
├── schema.sql              # SQLite / Cloudflare D1 schema + seed data
├── health.php              # Database connectivity health check endpoint
├── index.php               # Login portal
├── logout.php              # Session termination
├── Dockerfile              # PHP 8.2 Apache image with dynamic $PORT binding
├── render.yaml             # Render Docker web service blueprint
├── .htaccess               # Apache rewrite & sensitive file access blocks
└── .env.example            # Environment variable template
```

---

## Local Setup

1. **Configure Environment Variables**:
   Copy `.env.example` to `.env` and fill in your Cloudflare D1 values:
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   CF_API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=local
   ```

2. **Initialize Cloudflare D1 Schema**:
   Execute `schema.sql` against your Cloudflare D1 database (via Wrangler CLI or Cloudflare D1 REST API):
   ```bash
   npx wrangler d1 execute <your-d1-db-name> --remote --file=schema.sql
   ```

3. **Run Locally with PHP Built-in Server**:
   ```bash
   php -S localhost:8080
   ```
   Open `http://localhost:8080` and verify `http://localhost:8080/health.php` returns:
   ```json
   {"status":"ok","database":"connected"}
   ```

---

## Deploying to Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In the **Render Dashboard**, create a **New Web Service** connected to your repository (or deploy via `render.yaml` Blueprint).
3. Select **Docker** as the runtime and `/health.php` as the Health Check Path.
4. Under **Environment -> Add from .env**, add:
   - `CF_ACCOUNT_ID`
   - `CF_API_TOKEN`
   - `CF_D1_DATABASE_ID`
   - `APP_ENV=production`
5. Deploy and verify `https://<your-service>.onrender.com/health.php`.
