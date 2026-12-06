# Digital Rx — ডিজিটাল প্রেসক্রিপশন

Laravel 10 + MySQL prescription system for a doctor's chamber in Bangladesh.
Bangla / English screens and prints, A4 / A5 layouts, allergy and duplicate warnings, QR verification.

## Quick start (Laragon / local)

```bash
composer install
npm install && npm run build          # only needed if you change views/CSS/JS (built files are included)
cp .env.example .env && php artisan key:generate   # skip if you already have .env
php artisan migrate --seed
php artisan storage:link              # needed for signature / logo images
php artisan serve
```

Default users (password `changeme@123`, or `SEED_DEFAULT_PASSWORD` in `.env`; **change after first login**):
`admin@example.com`, `doctor@example.com`, `assistant@example.com`.

Demo data for training: `php artisan db:seed --class=DemoSeeder` (never on the live database).

### Optional packages (recommended)

```bash
composer require mpdf/mpdf chillerlan/php-qrcode
```

* **mpdf/mpdf** – real PDF download with correct Bangla letters (RX-19). Without it, the PDF button opens the print page and the browser's *Save as PDF* is used.
* **chillerlan/php-qrcode** – QR code drawn on the server (needed for QR inside the mPDF file). Without it, the print page draws the QR code in the browser.

## Tests

```bash
php artisan test        # 70 tests, uses in-memory SQLite by default
```

## Requirement status

| ID | Requirement | Where |
|----|-------------|-------|
| RX-01 | Laravel + MySQL, Git | this repo |
| RX-02 | Database tables | `database/migrations` |
| RX-03 | Login, roles Admin / Doctor / Assistant | `routes/web.php`, `RoleMiddleware`, policies |
| RX-04 | Doctor profile (name, degrees, BMDC, chamber, signature) | `DoctorProfileController`, Admin › Users |
| RX-05 | Patient registration, auto ID `P-000001` | `PatientController`, `Patient::nextCode()` |
| RX-06 | Search by ID, name, mobile | `Patient::scopeSearch` |
| RX-07 | Patient history | Patients › open patient |
| RX-08 | Medicine list add / edit | `MedicineController` |
| RX-09 | Import from Excel (.xlsx / .csv) | `MedicineImporter`, Medicines › Import |
| RX-10 | Complaints, vitals, diagnoses, investigations | `prescription_vitals`, `prescription_diagnoses`, `prescription_investigations`; Admin › Lists |
| RX-11 | Medicine autocomplete, Bangla dose / time / duration | `rx-form.js`, Admin › Dose presets |
| RX-12 | Bangla advice, several next visits | `prescription_advices`, `prescription_follow_ups` |
| RX-13 | Allergy and duplicate warnings | `SafetyChecker`, `config/rx.php` |
| RX-14 | Rx number `RX-2026-000001`, draft / final | `Prescription::nextNumber()`, `PrescriptionService` |
| RX-15 | Usual treatment per diagnosis (worked out live, no template tables) | `DiagnosisSuggester` |
| RX-16 | Repeat Rx | "Repeat Rx" button |
| RX-17 | Prescription list with filters | Prescriptions |
| RX-18 | A4 / A5 print with header and signature | `prescriptions/print.blade.php` |
| RX-19 | PDF download | `PdfRenderer` (mPDF) |
| RX-20 | QR verification | `/verify/{token}` |
| RX-21 | Dashboard | `DashboardController` |
| RX-22 | Audit log, backup, Excel export | Admin › Audit log / Backup & export, `php artisan rx:backup` |
| RX-23 | Testing + doctor trial | `tests/`, `docs/TEST_PLAN.md` |
| RX-24 | Deploy, backups, user guide | `docs/DEPLOYMENT.md`, `docs/USER_GUIDE.md` |
| — | Hospitals, clinics, schedules, fees, appointments, notifications | `AppointmentController`, `ScheduleController`, `AppointmentService` |
| RX-25–27 | Phase 2 (SMS, API) | not started (marked "Later") |
| RX-28 | Bangla / English | `lang/bn.json`, `lang/bn/*.php`, language switch |
