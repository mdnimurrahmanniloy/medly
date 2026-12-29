# Medly: Family Health Records with Secure Doctor Sharing

Medly keeps the health records of a whole family in one place: medicines, test reports, doctor visits, vaccinations and readings. The family can share chosen records with a verified doctor for a limited time, using a link or a QR code.

- **Course:** CSE470 Software Engineering
- **Section:** 9
- **Group:** 4
- **Live website:** https://medly.wasmer.app

# Group members

| Name | ID | Features |
|---|---|---|
| MD. Nimur Rahman Niloy | 24101088 | F1 to F5 |
| Prarona Dey Mou | 24101391 | F6 to F10 |
| Raina Tabassum | 22299231 | F11 to F15 |
| Md. Nihal Salekin | 22101639 | F16 to F20 |

# Class diagram

![Medly class diagram](docs/class-diagram.png)

# Features

- F1 - Family member profiles
- F2 - Health profile
- F3 - Medication management with allergy warning
- F4 - Vaccination tracker
- F5 - Caregiver permission management
- F6 - Medical document management
- F7 - Visit records
- F8 - Health timeline
- F9 - Pending test reports
- F10 - Health summary PDF
- F11 - QR sharing session
- F12 - Selective sharing with consent
- F13 - Doctor access portal
- F14 - Doctor verification
- F15 - Activity log
- F16 - Medicine reminder scheduling
- F17 - Adherence tracking
- F18 - Appointments and follow-up reminders
- F19 - Health measurements with chart
- F20 - Abnormal value alerts


# Technology

- Laravel 13 (MVC) with PHP 8.3
- Blade, Tailwind CSS and Alpine.js
- MySQL
- `dompdf/dompdf` for the PDF file and `bacon/bacon-qr-code` for the QR code

# MVC structure

- Models are in `app/Models`
- Views are in `resources/views`
- Controllers are in `app/Http/Controllers`
- Longer calculations are in `app/Services`
