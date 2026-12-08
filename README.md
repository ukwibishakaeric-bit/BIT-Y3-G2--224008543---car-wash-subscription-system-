# Online Car Wash Subscription System
- **Student:** UKWIBISHAKA ERIC
- **Registration Number:** 224008543
- **Repository:** `BIT-Y3-G1-224008543-CarWashSubscription`

## Setup Instructions (XAMPP)
1. Copy the project folder into `C:\xampp\htdocs\carwash-subscription\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, import `database/schema.sql`, then import `database/seed.sql`.
4. Verify credentials in `config/database.php` (`DB_NAME = carwash_subscription_db`, `DB_USER = root`, `DB_PASS = ''`).
5. Open `http://localhost/carwash-subscription/public/index.php` in your browser.

## Default Test Accounts
- **Admin:** `admin@carwash.rw` | Password: `Password123!`
- **Customer:** `eric.ukwibishaka@stud.ur.ac.rw` | Password: `Password123!`

## Routes Overview
- `index.php?route=plans` — View all monthly plans (Admin: Create, Edit, Delete plans)
- `index.php?route=vehicles` — Full CRUD for vehicles + AJAX live search
- `index.php?route=subscriptions` — Subscribe to plans, view subscription history, cancel active plans
- `index.php?route=api-vehicles&q=...` — JSON API endpoint for live vehicle search
- `index.php?route=login` / `register` / `logout` — Authentication with `password_hash()` and CSRF protection

## Test Plan (10 Test Cases)
| # | Test Case | Input / Action | Expected Result | Status |
|---|---|---|---|---|
| 1 | User Registration (Happy) | Submit valid username, email, password | User saved with hashed password; redirected to login with flash message | Pass |
| 2 | Duplicate Email Registration (Failure) | Register with `eric.ukwibishaka@stud.ur.ac.rw` | Rejected with error message; no duplicate row in `users` | Pass |
| 3 | User Login & Session | Login with `eric.ukwibishaka@stud.ur.ac.rw` / `Password123!` | Session regenerated; redirected to subscriptions page | Pass |
| 4 | Unauthorized Route Access | Visit `index.php?route=vehicles` without logging in | Redirected to `index.php?route=login` | Pass |
| 5 | Create Vehicle (Happy) | Add plate `RAH101K`, model `Toyota RAV4` | Inserted into `vehicles` with `user_id` FK; flash success shown | Pass |
| 6 | Duplicate Plate Number (Failure) | Submit existing plate `RAE412B` | `UNIQUE` constraint caught cleanly; friendly error displayed | Pass |
| 7 | Update & Delete Vehicle | Edit model name, then delete vehicle | Row updated and deleted in MySQL via prepared statements | Pass |
| 8 | Live AJAX Search (Fetch API) | Type `RAE` in vehicle search box | `GET index.php?route=api-vehicles&q=RAE` returns JSON; table updates without reload | Pass |
| 9 | Referential Integrity (`ON DELETE RESTRICT`) | Admin tries to delete `Standard Monthly` plan (in use) | MySQL blocks deletion; app catches `PDOException` and shows friendly alert | Pass |
| 10 | Security (XSS, SQLi & CSRF) | Enter `<script>alert(1)</script>` or `' OR '1'='1` or submit without CSRF token | XSS escaped via `htmlspecialchars()`, SQLi neutralized by PDO prepared statements, invalid CSRF returns 403 | Pass |





