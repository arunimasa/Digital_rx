# Test plan & one-week doctor trial (RX-23)

## Automated tests
`php artisan test` — 70 tests covering roles, patients, medicines and import, prescriptions,
warnings, numbering, vitals / diagnoses / investigations / advice / follow-up tables, usual treatment per diagnosis, appointments, schedule & fees, notifications, repeat, history filters, print, PDF, QR verify, dashboard, audit, export, backup, language.

## Manual checks before the trial
| # | Check | OK |
|---|---|---|
| 1 | Log in as each role; menus match the role table in the user guide | |
| 2 | Register patient with allergy "Penicillin"; prescribe Amoxicillin → red warning; finalise blocked until ticked | |
| 3 | Add two paracetamol brands → yellow duplicate warning | |
| 4 | Print A4 and A5 on the chamber printer; Bangla letters joined correctly; signature visible | |
| 5 | Download PDF; open on phone | |
| 6 | Scan QR from paper with a phone; verify page shows "Genuine" | |
| 7 | Import the real medicine Excel; spot check 10 medicines | |
| 8 | Create backup, restore on another PC | |
| 9 | Switch language বাংলা / English on every screen | |

## One-week trial log
Run in parallel with paper prescriptions for 7 chamber days.

| Day | Date | Patients | Rx finalised | Avg. time / Rx | Problems / requests | Fixed? |
|---|---|---|---|---|---|---|
| 1 | | | | | | |
| 2 | | | | | | |
| 3 | | | | | | |
| 4 | | | | | | |
| 5 | | | | | | |
| 6 | | | | | | |
| 7 | | | | | | |

Sign-off: doctor ______________  date ________
