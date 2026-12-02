# Tutoring & Course Center Management System (Mini-LMS & Administration)

A commercial-ready Laravel application for managing tutoring centers (*Bimbingan Belajar* / *Lembaga Kursus*), including programs, classes, students, attendance & teaching journals, tuition (`SPP`) billing, printable documents (*Kwitansi*, *Kartu Siswa*, *Sertifikat*), tutor honor recaps, CSV import/export, and bilingual UI (`ID` / `EN`).

## Customizing Institution Branding & Top-Left Logo

Buyers can customize the institution name, tagline, top-left sidebar logo, and printable document details directly from the Admin Panel without editing any Blade templates:

1. Sign in as **Admin** (`admin@bimbel.test` / `password` for the seeded demo).
2. Open **Pengaturan → Identitas & Logo** (or **Settings → Brand & Logo** in English) from the sidebar (`/settings/institution`).
3. Update the **Institution Name**, **Tagline / Subtitle**, address, phone, email, city, and director name.
4. Upload a custom logo image (`JPG`, `JPEG`, `PNG`, `WEBP`, or `SVG`, max `2MB`).
   - Uploaded logos are stored on Laravel's `public` disk under `storage/app/public/branding/logos` (accessible via `public/storage/branding/logos` after running `php artisan storage:link`).
   - If no custom logo is uploaded—or if you check **Remove logo & reset to monogram**—the header automatically displays a clean 2-letter monogram badge generated from your institution name.

## Customizing Certificate Design & Background

From **Sertifikat → Desain Sertifikat** (or **Certificates → Certificate Design** at `/certificates/design`), admins can customize the certificate template independently from Brand & Logo settings:

- **Supported Formats**: `JPG`, `JPEG`, `PNG`, `WEBP` (max `4MB`), stored on the `public` disk under `storage/app/public/branding/certificates`.
- **Recommended Orientation & Aspect Ratio**: **A4 Landscape (`297×210 mm` / `1.414:1` ratio)**, for example `1754 × 1240 px` (150 DPI) or `3508 × 2480 px` (300 DPI), with empty center space reserved for dynamic student details.
- **Text Alignment & Visibility**: Adjust **Certificate Text Color** (including Dark/Light quick presets), **Recipient Name Font Size (px)**, **Vertical Top Offset (px)**, and toggle whether the **Predicate / Grade** is shown. Removing the background reverts to the default built-in certificate design.

## Progressive Web App (PWA) Installation

The application includes `public/manifest.json`, `public/sw.js`, and PNG app icons (`public/icons/icon-192x192.png`, `public/icons/icon-512x512.png`) so users can install it as a standalone app:

- **Secure Context Requirement**: Browsers allow PWA installation on **`https://`** (production) or **`http://localhost` / `http://127.0.0.1`** (local development). Plain `http://` over a local LAN IP (e.g., `http://192.168.1.10`) will not show the install prompt unless served over HTTPS.
- **Desktop (Chrome / Edge)**: Click the **Install** icon in the address bar.
- **Android (Chrome)**: Open the browser menu (`⋮`) → **Install app** / **Add to Home screen**.
- **iOS (Safari)**: Tap **Share** → **Add to Home Screen**.

## Public Live Demo Mode (`DEMO_MODE`)

For public showcase deployments (e.g., Railway, Render, or shared demo servers), you can enable `DEMO_MODE` in `.env`:

```env
DEMO_MODE=true
DEMO_TTL_MINUTES=30
```

When `DEMO_MODE=true`:
- The login page displays one-click fill buttons for **Admin**, **Tutor**, and **Student** demo accounts.
- Each visitor is limited to creating at most **1 new record** per session/IP+UA across core modules.
- Seeded demo accounts (`is_seeded = true`) are protected from password resets or deletion.
- Non-seeded visitor records older than `DEMO_TTL_MINUTES` are automatically cleaned up by `php artisan demo:cleanup` (scheduled every 10 minutes via Laravel's scheduler and also triggered via a throttled 5-minute check). On Railway/cron hosts, run `php artisan schedule:run` every minute or `php artisan demo:cleanup` periodically.
- Keep `DEMO_MODE=false` (default) for normal production use.

## Deploying to Railway via GitHub (`Hanif-lgtm`)

This repository includes `Procfile`, `railway.json`, and `nixpacks.toml` for zero-config Railway deployment:

1. **Push to GitHub (`Hanif-lgtm`)**:
   ```bash
   git init
   git add .
   git commit -m "Prepare Laravel Bimbel LMS for Railway deployment"
   git branch -M main
   git remote add origin https://github.com/Hanif-lgtm/bimbel-app.git
   git push -u origin main
   ```
2. **Create Railway Project & MySQL Database**:
   - In Railway, click **New Project → Deploy from GitHub repo** and select `Hanif-lgtm/bimbel-app`.
   - Add a **MySQL** service in the same Railway project.
3. **Configure Environment Variables**:
   - Set `APP_KEY` (generate locally with `php artisan key:generate --show`), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<your-app>.up.railway.app`, `SESSION_SECURE_COOKIE=true`.
   - Map MySQL variables from Railway's MySQL service:
     `DB_CONNECTION=mysql`, `DB_HOST=${{MySQL.MYSQLHOST}}`, `DB_PORT=${{MySQL.MYSQLPORT}}`, `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`, `DB_USERNAME=${{MySQL.MYSQLUSER}}`, `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`.
   - For a **public live demo**, set `DEMO_MODE=true` and `DEMO_TTL_MINUTES=30`. For a **normal production / Gumroad** install, set `DEMO_MODE=false`.
4. **Persistent Storage (Recommended)**:
   - Mount a Railway Volume at `/app/storage/app/public` so uploaded logos, student photos, and certificate backgrounds persist across redeploys.
5. **Post-Deploy Migration & Seeding (Run via Railway Shell / CLI)**:
   - Container startup only boots the web server (so sleeping MySQL services won't crash startup). Run migrations and initial seeding once MySQL is online:
     ```bash
     php artisan migrate --force
     php artisan db:seed --force
     php artisan storage:link
     php artisan optimize:clear
     ```

## Quick Setup

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan optimize:clear
php artisan serve
```
