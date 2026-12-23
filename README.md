# Horizon TradeLink Solutions — Dynamic Business Website & Admin Panel

A responsive, SEO-friendly dynamic B2B business website built with **Core PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, **vanilla JavaScript**, and **CKEditor 5**.

## Folder Structure
- `/admin` — Secure admin login, dashboard, and all CRUD modules
- `/config` — `app.php` (auto base URL, upload limits) & `database.php` (PDO MySQL connection)
- `/includes` — Shared frontend header/footer, CSRF, HTML sanitizer, upload validation, and helpers
- `/assets` — Custom CSS, JS, and placeholder SVG images
- `/uploads` — User-uploaded media (protected against script execution via `.htaccess`)
- `database.sql` — Complete database schema and sample data

## Default Admin Login
- **URL:** `/admin/login.php`
- **Username:** `admin`
- **Password:** `Admin@123`
*(Change this immediately after login under **Site Settings -> Change Admin Password**.)*

---

## Setup on XAMPP (Local Windows/macOS)
1. Copy the project folder into `C:\xampp\htdocs\trader` (or your `htdocs` root).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create a database named `salescorporation` (or import `database.sql` directly — it creates `salescorporation` automatically), and import `database.sql`.
4. Open `config/database.php` and verify:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'salescorporation');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
5. Ensure Apache `mod_rewrite` is enabled (enabled by default in XAMPP) so `.htaccess` SEO URLs work.
6. Visit `http://localhost/trader/` and `http://localhost/trader/admin/`.

---

## Setup on cPanel (Production)
1. Upload the project files into `public_html/` (or a subdomain folder) via File Manager or FTP/Git.
2. In cPanel, open **MySQL Databases**:
   - Create a new database (e.g., `cpaneluser_trader`).
   - Create a database user with a strong password and assign **All Privileges** to the database.
3. Open **phpMyAdmin** in cPanel, select your new database, and import `database.sql` (if your cPanel user lacks `CREATE DATABASE` permission, remove the `CREATE DATABASE` / `USE` lines at the top of `database.sql` before importing).
4. Edit `config/database.php` with your cPanel `DB_NAME`, `DB_USER`, and `DB_PASS`.
5. Ensure `/uploads` and its subdirectories have `755` permissions so PHP can save uploaded images and videos.
6. Visit `https://yourdomain.com/` and `https://yourdomain.com/admin/`.

---

## Security & SEO Highlights
- Prepared PDO statements across all queries (`ATTR_EMULATE_PREPARES => false`)
- `password_hash()` (bcrypt) & session regeneration on login + brute-force lockout
- CSRF token verification on all admin and frontend forms
- DOMDocument allowlist HTML sanitization for CKEditor content
- Mandatory `alt` attributes on every `<img>` (enforced in admin uploads, CKEditor content, and frontend fallback)
- `.htaccess` clean URLs, `sitemap.xml` (`sitemap.php`), and `robots.txt`
