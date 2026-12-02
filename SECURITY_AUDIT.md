# Security Audit & Hardening Report

**Application**: Tutoring & Course Center Management System (Mini-LMS & Administration)  
**Scope**: Authentication, RBAC/IDOR, Mass Assignment, XSS/SQLi, File Uploads, CSV Import/Export, and Production/`DEMO_MODE` Hardening.

---

## Findings & Remediations

| Severity | Finding | Affected File / Route | Fix Applied |
| :--- | :--- | :--- | :--- |
| **Medium** | **Stored XSS via Raw SVG Upload**: `logo` accepted `.svg` files without stripping `<script>`, `on*` event handlers, or `javascript:` URIs. | [InstitutionSettingController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/InstitutionSettingController.php) (`PUT /settings/institution`) | Added `sanitizeSvg()` to strip `<script>`, `<foreignObject>`, `<iframe>`, `<object>`, `<embed>`, inline `on*` attributes, and `javascript:`/`data:text/html` URIs before storing to `public` disk with randomized hash filenames. |
| **Medium** | **CSV Formula Injection (DDE)**: Exported student & tuition CSV cells did not escape leading `=`, `+`, `-`, `@`, `\t`, or `\r` characters. | [StudentController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/StudentController.php), [TuitionController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/TuitionController.php) (`students.export`, `tuitions.export`) | Created [CsvHelper.php](file:///c:/laragon/www/bimbel-app/app/Support/CsvHelper.php) (`sanitizeRow()`) and applied it to all exported rows in both controllers. |
| **Medium** | **Missing Login Brute-Force Rate Limit**: `POST /login` had no request throttling. | [routes/web.php](file:///c:/laragon/www/bimbel-app/routes/web.php) (`login.attempt`) | Added `throttle:10,1` middleware to `POST /login`. |
| **Low** | **Unbounded CSV Import Row Count**: `students.import` validated file size (`2MB`) but not row count. | [StudentController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/StudentController.php) (`students.import`) | Enforced a `1,000` data-row cap per CSV import inside a `DB::transaction`. |
| **Low** | **Non-Tutor ID Assignment**: `tutor_id` / `substitute_tutor_id` checked `exists:users,id` without scoping `role = 'tutor'`. | [AttendanceController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/AttendanceController.php), [CourseClassController.php](file:///c:/laragon/www/bimbel-app/app/Http/Controllers/CourseClassController.php) | Scoped `Rule::exists('users', 'id')->where('role', User::ROLE_TUTOR)`. |
| **Low** | **Debug Mode Enabled in `.env.example`**: `APP_DEBUG=true` by default in template. | [.env.example](file:///c:/laragon/www/bimbel-app/.env.example) | Changed default to `APP_DEBUG=false`. |

---

## Verified Controls (No Issues Found)

- **RBAC & IDOR**:
  - Admin-only routes (`/programs`, `/students`, `/tuitions`, `/tutors`, `/certificates`, `/settings/institution`) are protected by `role:admin`.
  - Tutors are scoped to their own `tutor_id` (or `substitute_tutor_id` for session view) in `CourseClassController` and `AttendanceController`; unauthorized access aborts with `403`.
  - Students (`role = 'student'`) are restricted to `/dashboard` (Portal Siswa) and `PATCH /notifications/{notification}/read` (verified with `$user->student_id === $notification->student_id`).
- **XSS & SQLi**:
  - Zero unescaped `{!! ... !!}` Blade outputs across `resources/views/`.
  - Zero raw SQL (`whereRaw`, `orderByRaw`, `DB::raw`) across `app/`.
- **CSRF & `DEMO_MODE`**:
  - All state-changing routes use standard Laravel CSRF protection.
  - `EnforceDemoLimits` restricts visitors to 1 creation per session/IP+UA and protects seeded accounts (`is_seeded = true`) from password resets or deletion when `DEMO_MODE=true`.
