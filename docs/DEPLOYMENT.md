# Deployment & handover (RX-24)

## 1. Server

Works on a chamber PC (Laragon on Windows) or a Linux VPS / shared hosting.

* PHP 8.1+ with `pdo_mysql, mbstring, zip, gd, xml, intl`
* MySQL 5.7+ / MariaDB 10.3+, database `utf8mb4_unicode_ci`
* Composer; Node 18+ only if you rebuild assets

## 2. Install

```bash
git clone <repo> digital-rx && cd digital-rx
composer install --no-dev --optimize-autoloader
composer require mpdf/mpdf chillerlan/php-qrcode     # PDF + server QR (recommended)
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://rx.yourclinic.com      # QR codes point here, must be reachable from phones
DB_DATABASE=digital_rx
DB_USERNAME=...
DB_PASSWORD=...
SEED_DEFAULT_PASSWORD=<strong password>
```

```bash
php artisan migrate --seed --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Web server document root must be the `public/` folder. Use HTTPS (Let's Encrypt).
Log in as each default user and **change the passwords** (Account & password).

Upgrading an existing install: `git pull && composer install && npm install && npm run build && php artisan migrate --force && php artisan optimize:clear`.
The December 2026 upgrade moves each prescription's vitals, advice, tests, diagnosis lines and next-visit date into the new detail tables and fills the lists (diagnoses, tests, advice, vitals). Take a backup first (Admin › Backup & export).

## 3. Backups

* Automatic: nightly at 23:30 via the scheduler, kept for *Settings › Keep backups for* days.
  * Linux cron: `* * * * * cd /path/digital-rx && php artisan schedule:run >> /dev/null 2>&1`
  * Windows Task Scheduler: every 1 minute run `C:\laragon\bin\php\php-8.x\php.exe C:\laragon\www\Digital_rx\artisan schedule:run`
* Manual: Admin › Backup & export › *Create backup now*, or `php artisan rx:backup`.
* Files are in `storage/app/backups/*.sql.gz`. **Copy them off the machine** (Google Drive / USB) at least weekly.
* Restore: unzip, then `mysql -u root -p digital_rx < file.sql` (or phpMyAdmin / HeidiSQL import).
* Also back up `storage/app/public` (signatures, logos).

## 4. Handover checklist

- [ ] Admin › Settings: clinic name, prefixes, default paper size, language
- [ ] Each doctor: Doctor profile complete, signature uploaded, test print on the chamber printer (A4 and A5)
- [ ] Medicines imported (Medicines › Import from Excel)
- [ ] QR code on a print scanned with a phone opens the verify page
- [ ] Backup created and restored once on another PC
- [ ] Staff trained with `docs/USER_GUIDE.md`
