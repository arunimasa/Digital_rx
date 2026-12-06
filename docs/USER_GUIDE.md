# User guide / ব্যবহার নির্দেশিকা

Switch language any time with **বাংলা | EN** at the top right.

## Roles
| | Admin | Doctor | Assistant |
|---|---|---|---|
| Register / search patients | ✔ | ✔ | ✔ |
| Write, finalise prescriptions | | ✔ | |
| Print final prescriptions | ✔ | ✔ | ✔ |
| Appointments, schedule & fees | ✔ | ✔ (own) | ✔ (their doctor) |
| Medicines | ✔ | ✔ | |
| Lists (diagnoses, tests, advice, vitals, hospitals, clinics) | ✔ | adds while writing | |
| Users, settings, audit log, backup | ✔ | | |

## Assistant: register a patient / রোগী নিবন্ধন
1. **Patients › New patient** (রোগী › নতুন রোগী).
2. Enter name, age, sex, mobile and **allergies** (comma separated, e.g. `Penicillin, Sulfa`).
3. Save. The ID (e.g. `P-000123`) is created automatically; write it on the patient's card.
4. Search later by ID, the number only (`123`), name or mobile.

## Assistant: appointments, schedule and fees / অ্যাপয়েন্টমেন্ট
An assistant works for one doctor (the admin sets this in *Users*).

1. **Schedule & fees:** add the doctor's sittings: days, clinic, time, maximum serials, and the fee for a new patient, a follow-up and a report check.
2. **Appointments › Book a serial:** search the patient (or register a new one), pick the date and visit type. The fee is filled in from the schedule and can be changed. Tick *Paid now* if the fee is collected, and *Patient is here now* if they are waiting.
3. When the patient arrives, click **Arrived**. When it is their turn, click **Send in**: the doctor gets a notification and the patient's prescription opens with one click.
4. When the doctor finalises, you get a notification. Click **Print**, collect the fee if not paid, then click **Done**.
5. The top of the page shows today's serials, who is waiting, fees collected and fees still due. Use ‹ › to look at other days.

Notifications show as a number next to *Notifications* in the menu, and a new one pops up at the bottom right.

## Doctor: write a prescription / প্রেসক্রিপশন লেখা
1. From **Waiting now** on the dashboard (or a notification) click **Write prescription**, or open the patient › *New prescription*.
2. Allergies appear in red under the patient name. Hospital and clinic come from the appointment or your last prescription.
3. **Chief complaints**, then **On examination**: one box per vital (BP as `120/80`). BMI is worked out from weight and height.
4. **Diagnosis:** type and pick one or more; the first is the main one (★ makes another the main one). A diagnosis is needed to finalise. Free-text notes go underneath.
5. **Your usual treatment:** once you have finalised 5 prescriptions with the same main diagnosis, a green box shows the medicines, tests and advice you usually give for it. *Preview* shows them; *Apply* adds them (nothing you wrote is removed). It is worked out from your own prescriptions each time; nothing is stored separately.
6. **Investigations / tests:** pick from the list or type a new one.
7. **Medicines:** type 2–3 letters of the brand or generic and pick from the drop-down (only medicines in the list can be used). Dose / time / instruction / duration offer Bangla choices. Add **remarks** under a medicine if needed.
8. **Warnings:** a red box = allergy, yellow = same medicine twice. To finalise anyway, tick *I have reviewed the warnings*.
9. **Advice:** pick from the list (only advice in the print language is shown) or type a new line. **Next visits:** one or more dates, each with an optional note (e.g. *with CBC report*).
10. **Save draft** (can edit later) or **Finalise** (locked, gets QR code). Print A4 / A5, or Download PDF.

**Templates page** (menu › Templates): one template per diagnosis the doctor has used as the main one, built from their own finalised prescriptions. Open a diagnosis to see the usual treatment now (medicines with dose and share, tests, advice), a month-by-month table of how often each medicine was given, and the **history of medication changes**: for every month, which medicines were started, stopped, switched to another brand of the same generic, or given at a new dose, with the prescriptions behind it. The admin can choose a doctor at the top. *History* in the green box on the prescription screen opens the same page.

A diagnosis, test or advice missing from the list can be added while writing: type it and choose *+ Add … to the list*.
**Repeat Rx:** on an old prescription click *Repeat Rx*, check doses, save.

## Print language
*Print language* on the prescription chooses Bangla or English labels and digits on paper, independent of the screen language.

## Admin
* **Users:** add users, set role, disable leavers (they can no longer log in).
* **Users:** for an assistant, choose the doctor they work for.
* **Settings:** clinic name, ID prefixes, QR on/off, and the numbers behind *your usual treatment* (5 prescriptions, medicines in 40 %, tests and advice in 30 %, last 12 months).
* **Lists:** diagnoses (with ICD-10), tests, advice (Bangla and English), vitals, hospitals and clinics. Turn a row off instead of deleting it.
* **Dose presets:** the Bangla / English choices for dose, time, duration, instruction.
* **Audit log:** who created / changed / finalised what, logins.
* **Backup & export:** database backup, Excel export of patients, prescriptions, medicines.

## Medicines import
Medicines › Import from Excel › download the sample file, fill it (`Brand Name, Generic, Strength, Dosage Form, Company`), upload. Re-importing the same file updates, it does not duplicate.
