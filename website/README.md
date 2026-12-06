# Furniture Store Management

A Laravel and Bootstrap application for managing furniture products, sales, customers, suppliers, purchases, and inventory.

## Features

- Role-based admin and cashier accounts with session login
- Product and category management, inventory dashboard, and configurable per-product low-stock alerts
- Sales invoices with inventory deduction, partial payments, and printable receipts
- Date-filtered sales reports with gross sales, payments, balances, print, and Excel-compatible CSV export
- Customer records and supplier directory
- Supplier purchase receipts that increase inventory
- Printable inventory reports with Excel-compatible CSV export
- Sanctum-protected product API with time-limited staff tokens

## Setup for a new database

1. Install dependencies:

   ```powershell
   composer install
   ```

2. Create `.env` if needed, set the database connection to a **new, empty database**, then generate the application key:

   ```powershell
   if (!(Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   ```

3. Run migrations against that empty database:

   ```powershell
   php artisan migrate
   ```

4. Create the first admin account. The command asks for the name, email, role, and password without storing a default test credential:

   ```powershell
   php artisan staff:create-user
   ```

5. Optionally make uploaded product images publicly accessible:

   ```powershell
   php artisan storage:link
   ```

6. Start the local server:

   ```powershell
   php artisan serve
   ```

Open `http://127.0.0.1:8000/` to see the public welcome dashboard and select Admin or Cashier. The selection opens the login form for that role; sign in with the account's email and password. The selected role must match the role saved for the account. Bootstrap is loaded from a CDN; no frontend build is required.

## Existing database warning

This application has previously been used with tables created manually, outside Laravel migrations. Before using it with that database, back it up and reconcile its existing schema with Laravel's migration history. Do **not** run pending migrations on the existing database as-is. The safest way to try the new features is to configure a separate, empty test database and migrate that database. Until the reorder-level migration is applied, legacy databases continue to use a default alert level of 5.

## Main routes

- `/` — public welcome dashboard with Admin/Cashier selection
- `/login?role=admin` or `/login?role=cashier` — staff login for the selected role
- `/showroom` — dashboard and product list
- `/showroom/categories` — admin category management
- `/showroom/inventory` — inventory levels
- `/sales` — sales and invoices
- `/customers` — customer records
- `/suppliers` and `/purchases` — admin supplier and stock-receipt management
- `/showroom/reports` — printable inventory report and CSV export
- `/showroom/reports/sales` — admin sales report with date filters, print, and CSV export

## Product API

Obtain a Sanctum bearer token with the staff credentials:

```powershell
$login = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/login `
  -ContentType 'application/json' `
  -Body '{"email":"admin@example.com","password":"your-password"}'
$headers = @{ Authorization = "Bearer $($login.token)" }
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/products -Headers $headers
```

Tokens expire after 12 hours. Admin tokens can create and delete products; cashier tokens are read-only. Revoke the current token with `POST /api/logout`.
