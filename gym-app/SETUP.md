# Gym booking app - first version (manual payment)

This folder is an "overlay" for a fresh Laravel project. Write-up was done against Laravel 11 style code; Laravel 11 no longer gets security fixes (since March 2026), so use the current version (Laravel 13, PHP 8.3 or higher) and tell me if any error appears.
It uses the MariaDB tables you already created. It does NOT use Laravel migrations.

## What works in this version
- Pricing page, plan selection, checkout
- New customer: name, phone, email (typed twice), password -> account created (unverified) -> 6-digit email code
- Order, then manual payment: bank / DuitNow details + order number as reference, receipt upload (JPG, PNG, PDF)
- Admin page (boss): list of orders to confirm, see receipt, Confirm or Reject (with reason), mark a customer's email as verified by hand
- Confirm creates the membership (sessions + expiry) in one database transaction; one order can never create two memberships
- Customer account page (plans, sessions left, expiry, orders)
- Unpaid orders expire (command `php artisan orders:expire`)

Not built yet: Billplz, forgot password, class booking and session counting, WhatsApp/Telegram notification, admin 2-step login.

## Setup on your local PC
1. Create a Laravel project:  `composer create-project laravel/laravel gym`
2. Copy the folders from this overlay (app, config, resources, routes, database/sql) into the project and overwrite when asked
   (this replaces `routes/web.php` and `app/Models/User.php`).
3. Delete the files inside `database/migrations/` (the default ones would try to create a `users` table). Do NOT run `php artisan migrate`.
4. On an empty database run `database/sql/001_base_schema.sql` first (skip if you already created these tables), then `database/sql/002_checkout_changes.sql` (adds account status, email verification, email_codes table).
   Optional: run `003_sample_plans.sql` for test plans. Replace them with your real plans later (price_sen = RM x 100).
5. Edit `.env`:
```
APP_NAME="Your Gym"
APP_TIMEZONE=Asia/Kuala_Lumpur
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gym
DB_USERNAME=...
DB_PASSWORD=...
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log

GYM_NAME="Your Gym"
GYM_CONTACT_PHONE=
GYM_BANK_NAME=
GYM_BANK_ACCOUNT_NAME=
GYM_BANK_ACCOUNT_NO=
GYM_ORDER_EXPIRY_HOURS=24
```
   With `MAIL_MAILER=log` the verification code is written to `storage/logs/laravel.log` (no real email is sent while testing).
   `mysql` works for MariaDB too.
6. Generate the key and create your admin:
```
php artisan key:generate
php artisan admin:create boss@example.com "Boss Name"
php artisan serve
```
7. Optional: put your DuitNow QR image at `public/duitnow-qr.png`; it will show on the payment page.

## Test checklist
1. Open http://127.0.0.1:8000, select a plan, fill the form -> account created, code appears in `storage/logs/laravel.log`.
2. Place order -> payment page shows the order number -> upload a receipt.
3. Log in as admin (/login) -> Admin -> open the order -> Confirm.
4. Log in as the customer -> Account shows the plan. Enter the email code at /verify-email (account page needs a verified email).
5. Try: wrong code, same email twice, Confirm pressed twice, upload a .txt file, open /admin/orders as a customer (should be 403).

## Moving to Plesk
- PHP 8.3+ for the domain (check Plesk supports it). Set the document root to the project's `public` folder.
- Create `.env` on the server (never upload your local one); set `APP_ENV=production`, `APP_DEBUG=false`, live database details,
  real SMTP details (`MAIL_MAILER=smtp`, host, port, username, password, `MAIL_FROM_ADDRESS`), and turn on SSL.
- Run `001_base_schema.sql` and `002_checkout_changes.sql` there too.
- Make `storage` and `bootstrap/cache` writable. Receipts are saved in `storage/app/private` (not public).
- Scheduled task (cron) every 15 minutes:  `php artisan orders:expire`
- Back up the database and `storage/app/private/receipts`.
