# EVstore — Bike Showroom & Store Management System

A complete PHP + MySQL management system for a motorbike showroom: stock/inventory, purchases, sales (cash + installment), installment tracking, customers, workers (attendance + salary), expenses, and a reporting dashboard.

## Tech Stack

- **Backend:** PHP (procedural/OOP mix, no framework) with PDO + prepared statements
- **Database:** MySQL
- **Frontend:** Bootstrap 5, vanilla JavaScript (`fetch` for AJAX)
- **Charts:** Chart.js
- **Confirmations:** SweetAlert2

## Setup (XAMPP / Laragon / WAMP)

1. **Place the project in your web root.**
   If you're using XAMPP, copy (or symlink) this folder into `C:\xampp\htdocs\evstore` so it's reachable at `http://localhost/evstore/`.

   This machine already has it linked:
   ```
   C:\xampp\htdocs\evstore  →  C:\projects\EVstore   (directory junction)
   ```
   so you can open **http://localhost/evstore/** directly once Apache + MySQL are running (via the XAMPP Control Panel).

2. **Import the database.**
   Open phpMyAdmin (or the `mysql` CLI) and import `database.sql`. It creates the `evstore` database, full schema, and sample seed data (a few bikes, one customer with an active installment plan, two workers, some expenses).
   ```
   mysql -u root -e "CREATE DATABASE evstore CHARACTER SET utf8mb4;"
   mysql -u root evstore < database.sql
   ```

3. **Check `config/config.php`.**
   Default DB credentials are `root` / (no password) on `localhost`, matching a stock XAMPP install. Update `DB_USER` / `DB_PASS` if yours differ. `BASE_URL` defaults to `/evstore` — change it if you placed the project at a different path.

4. **Log in.**
   Go to `http://localhost/evstore/` →
   - Username: `naimatdev`
   - Password: `naimat123`

## Folder Structure

```
/config          DB connection + app constants
/includes        header/sidebar/footer, auth_check, shared functions
/modules
  /dashboard     stat cards, sales trend / profit-expense / stock charts, recent activity
  /inventory     stock list, add/edit/delete (only while in_stock)
  /purchases     supplier invoices — add multiple bikes to stock in one entry
  /sales         cash & installment sales — auto-generates the installment schedule
  /installments  all plans, overdue highlighting, mark-as-paid
  /customers     serial-number registry + full purchase/installment history lookup
  /workers       attendance calendar, monthly salary calculation & payment
  /expenses      category-based expense log
  /reports       date-range P&L report, printable
/assets/css, /assets/js
/api             JSON endpoints used by SweetAlert2 + fetch (delete, mark-paid, mark-attendance)
includes/lang.php  English/Urdu dictionary + t() translation helper
set_lang.php     switches the session language and redirects back
database.sql     full schema + seed data
login.php / logout.php / index.php
```

## Language

A language pill (EN / اردو) sits in the top-right of every page, including the login screen. It's a per-session preference — no page reload loses your place, and the whole interface (navigation, forms, tables, buttons, validation messages, and the SweetAlert2 popups) switches, not just labels. Urdu mode also switches the page to right-to-left layout with the Noto Nastaliq Urdu typeface, while numbers, serial numbers, and dates stay left-to-right for readability. To add or adjust a translation, edit the dictionary in `includes/lang.php`.

## Business Logic (implemented exactly as specified)

- **Profit per sale** = `sale_price − bike.purchase_price`, stored on the `sales` row at creation time.
- **Net Profit (Reports)** = `SUM(sales.profit)` − `SUM(expenses.amount)` for the selected period.
- **Installment remaining balance** = `total_amount − advance_amount − SUM(amount_paid WHERE status='paid')`.
- **Overdue detection** is computed dynamically on every page load (`due_date < CURDATE() AND status != 'paid'`), not via a scheduled job.
- **Salary deduction** = `(monthly_salary / 30) × (absent_days + leave_days_beyond_quota)`. The free paid-leave quota (`ALLOWED_PAID_LEAVES_PER_MONTH`, default 2) and the day divisor (`SALARY_DAY_DIVISOR`, default 30) are both configurable in `config/config.php`.
- **Serial numbers** (`CUST-0001`, `BIKE-0001`, `SALE-0001`, `PUR-0001`, `EMP-0001`) are zero-padded, sequential per entity, generated from `COUNT(*)+1`.
- A bike's status flips to `sold` the instant a sale is recorded against it, and it immediately disappears from the "available bikes" dropdown on the New Sale form.
- A worker's salary can only be processed once per calendar month (enforced both in application logic and a `UNIQUE(worker_id, month, year)` DB constraint).

## Security

- All queries use PDO prepared statements — no string-concatenated SQL.
- Passwords hashed with `password_hash()` / verified with `password_verify()`.
- Every page under `/modules` and `/api` requires an authenticated session (`includes/auth_check.php`).
- All output is escaped with `htmlspecialchars()` via the `h()` helper.
- Every state-changing form and AJAX call carries a CSRF token, verified server-side before any write.

## Verified

This build was smoke-tested end-to-end on a local XAMPP install: every module page (22 routes) was crawled while authenticated with zero PHP warnings/notices/fatals, and the following flows were exercised against a live MySQL database — new customer creation, new stock via both Inventory and Purchases, a cash sale, an installment sale (12-month schedule auto-generated correctly), marking an installment payment as paid (remaining balance recalculated correctly), attendance marking, monthly salary processing (deduction math verified by hand), duplicate-salary prevention, and expense entry. Dashboard and Reports totals were cross-checked against direct DB queries and matched exactly.

## Default Login

- Username: `naimatdev`
- Password: `naimat123`

Change this password (or add more staff users with the `staff` role) directly in the `users` table once you're up and running — there's no self-serve "add user" screen in v1.
