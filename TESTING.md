# QA & Pre-Release Testing Checklist

A practical verification checklist for the **Tutoring & Course Center Management System (Mini-LMS & Administration)** before packaging or deploying.

---

## 1. Fresh-Install & Automated Test Baseline

Run these commands from the project root to verify a clean database state, public storage symlink, and automated feature tests:

```powershell
php artisan migrate:fresh --seed
php artisan storage:link
php artisan optimize:clear
php artisan test --filter=BimbelManagementTest
php artisan serve
```

- [ ] `migrate:fresh --seed` completes with zero errors.
- [ ] `public/storage` symlink exists and resolves to `storage/app/public`.
- [ ] `php artisan test --filter=BimbelManagementTest` passes (`12 tests, 139 assertions`).
- [ ] `http://127.0.0.1:8000` redirects to `/login` cleanly with no console or Vite errors.

### Seeded Demo Accounts
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@bimbel.test` | `password` |
| **Tutor** | `budi@bimbel.test` / `siti@bimbel.test` / `andi@bimbel.test` | `password` |
| **Student** | `siswa@bimbel.test` (Student #1) | `password` |
| **Student (Auto)** | `sis-2026-0002@student.local` (Students #2–#8) | `SIS-2026-0002` (matches NIS) |

---

## 2. Authentication, RBAC & First-Login Onboarding

- [ ] **Admin login** (`admin@bimbel.test`): redirects to `/dashboard`, shows 4 KPI cards, monthly `SPP` collection progress bar, today's classes, and unpaid invoices.
- [ ] **First-login guide**: opens automatically on first login (`onboarding_completed_at` is `null`).
  - [ ] Clicking **Next** / **Previous** navigates steps; quick-jump links match the active role.
  - [ ] Clicking **Skip / Dismiss** or **Finish & Don't Show Again** saves `onboarding_completed_at` and prevents auto-opening on refresh.
  - [ ] Clicking **Panduan Fitur** / **Feature Guide** in the top header reopens the guide anytime.
- [ ] **Tutor login** (`budi@bimbel.test`):
  - [ ] Sees tutor-specific onboarding steps (`Assigned Classes`, `Record Attendance`, `Session History`).
  - [ ] Can access `/dashboard`, `/classes`, `/attendances`.
  - [ ] Receives `403` on admin-only routes (`/programs`, `/students`, `/tuitions`, `/tutors`, `/settings/institution`).
- [ ] **Student login** (`siswa@bimbel.test`):
  - [ ] Sees **Portal Siswa** (`/dashboard`) with attendance percentage, enrolled classes, and tuition status.
  - [ ] Receives `403` on `/classes`, `/attendances`, `/tuitions`, `/programs`.

---

## 3. Bilingual Language Switcher (`ID` / `EN`)

- [ ] Click **EN** in the top header (or on `/login`): UI navigation, headings, table headers, badges, and onboarding guide switch to English immediately.
- [ ] Refresh page and log out/in: preference persists via session and `users.locale`.
- [ ] Click **ID**: UI switches back to Indonesian.

---

## 4. Institution Brand & Logo (`/settings/institution`)

- [ ] Update **Institution Name**, **Tagline**, address, phone, email, city, and director name.
- [ ] Upload a custom logo (`JPG`, `PNG`, `WEBP`, or `SVG`, max `2MB`): top-left sidebar logo, login page logo, and Student ID Card header update immediately.
- [ ] Check **Remove logo & reset to monogram** and save: top-left header reverts cleanly to the 2-letter monogram badge.
- [ ] Confirm **Brand & Logo** page contains only institution identity/logo fields (certificate design is separate under `/certificates/design`).

---

## 5. Programs, Classes & Tutors CRUD

- [ ] **Programs** (`/programs`): create, edit, toggle active/inactive, and delete a program.
- [ ] **Classes** (`/classes`): create a batch linked to a program and tutor, set schedule days/times/room/capacity, and view `/classes/{id}` roster.
- [ ] **Tutors** (`/tutors`): create/edit a tutor with `honor_per_session` rate.

---

## 6. Students, Auto Accounts, Photos & CSV Import/Export

- [ ] **Manual create with blank email** (`/students/create`):
  - [ ] Auto-generates `NIS` (`SIS-YYYY-XXXX`), internal email (`sis-yyyy-xxxx@student.local`), and initial password = `NIS`.
  - [ ] Success banner displays the generated email and initial password.
- [ ] **Manual create with explicit email**: uses the provided email (rejects duplicates).
- [ ] **Photo upload**: upload a `JPG`/`PNG` photo (max `2MB`) on create/edit; verify preview and **Remove current photo** option on edit.
- [ ] **Password reset**: on `/students/{id}`, click **Reset Password to NIS** and verify the student can log in using their `NIS` as password.
- [ ] **CSV Template & Import** (`/students`):
  - [ ] Download `/students/template` and confirm `email` column is present and optional.
  - [ ] Import a CSV containing one row with an explicit email and one row with a blank email; verify both students and linked `student` user accounts are created.
- [ ] **CSV Export**: `/students/export` downloads a UTF-8 CSV readable in Excel.
- [ ] **Artisan CLI check**: `php artisan bimbel:create-student --name="Test CLI" --email="cli@bimbel.test" --password="password123"` creates a linked student account cleanly.

---

## 7. Attendance, Tutor Absences & Targeted Cancellation Notices

- [ ] **Completed session** (`/attendances/create`): record topic, notes, and student statuses (`Hadir`, `Izin`, `Sakit`, `Alpha`). Re-submitting the same class + date updates existing records without creating duplicates.
- [ ] **Substituted session (`substituted`)**:
  - [ ] Selecting **Diganti Tutor Lain** / **Substituted** requires choosing a **Substitute Tutor**.
  - [ ] Student attendance is recorded normally; original class tutor assignment remains unchanged.
- [ ] **Cancelled (`cancelled`) & Rescheduled (`rescheduled`) sessions**:
  - [ ] Student attendance table hides/skips recording so students are not falsely marked `Alpha`.
  - [ ] **Targeted notifications**: ONLY active students enrolled in that specific class receive a `SessionNotification` in **Portal Siswa** (students in other classes do not).
  - [ ] **Mark as Read**: student can mark the cancellation notice as read (`PATCH /notifications/{id}/read`).
  - [ ] **Ready-to-Copy Notice**: `/attendances/{session}` displays the formatted cancellation block and **Copy Cancellation Notice** button.
  - [ ] **Selective Email Dispatch**: students with external emails receive `SessionCancelledMail`, while `@student.local` internal emails are skipped safely without crashing.
  - [ ] **No duplicate notifications**: minor edits to an already-cancelled session update the message without creating duplicate rows or resending emails.

---

## 8. Tutor Honor Recap (`/tutors/recap`)

- [ ] Filter by month and year.
- [ ] Verify `completed` sessions credit the regular `tutor_id`, `substituted` sessions credit `substitute_tutor_id` (not the absent tutor), and `cancelled`/`rescheduled` sessions are excluded from billable counts and honor totals.

---

## 9. Tuition (`SPP`) Billing & Printable Documents

- [ ] **Bulk Generate**: click **Generate SPP Massal** on `/tuitions` for a month/year; verify no duplicate invoices are created if run twice.
- [ ] **Record Payment & Receipt**: mark an unpaid invoice as **Lunas** (Cash/Transfer/QRIS), then open **Cetak Kwitansi** (`/tuitions/{id}/receipt`) and verify print layout (`@media print`).
- [ ] **Export CSV**: `/tuitions/export` downloads filtered tuition records.
- [ ] **Student ID Card** (`/students/{id}/id-card`):
  - [ ] Renders uploaded photo cleanly (`object-cover`).
  - [ ] Clicking **Use Blank Photo Box (3x4)** (`?blank_photo=1`) renders the `Tempel Foto 3x4` guide box.
- [ ] **Certificates & Custom Design** (`/certificates`, `/certificates/design`):
  - [ ] Upload a landscape A4 background image (`JPG`/`PNG`/`WEBP`, max `4MB`), adjust text color, name font size, vertical top offset, and predicate visibility toggle.
  - [ ] Open `/certificates/{id}/print` and verify full-bleed background rendering and clean fallback when the custom background is removed.
