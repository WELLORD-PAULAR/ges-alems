# GEMS-AMES

Enrollment and academic learning management for GEMS-AMES, rebuilt in Laravel
from the old PHP application. This repository currently covers the enrollment
side; the work is split into vertical slices so three people can build in
parallel.

## Stack

| Layer           | Choice                         |
| --------------- | ------------------------------ |
| Framework       | Laravel 13 (PHP 8.3+)          |
| Frontend        | Inertia 3 + Vue 3 + TypeScript |
| Styling         | Tailwind CSS 4 (Vite)          |
| Auth            | Fortify                        |
| Tests           | Pest                           |
| Style           | Pint                           |
| Static analysis | Larastan / PHPStan level 7     |

## Requirements

- PHP 8.3 or newer (`php -v`)
- Composer 2
- Node 22 or newer and npm (CI uses 22)
- SQLite (default) or MySQL for the legacy import
- [Herd](https://herd.laravel.com/) or any local web server

## Local setup

1. `composer install`
2. `cp .env.example .env` (PowerShell: `Copy-Item .env.example .env`)
3. `php artisan key:generate`
4. Set `DEV_ADMIN_PASSWORD` and `DEV_TEACHER_PASSWORD` in `.env` (any local passwords)
5. `php artisan migrate`
6. `php artisan db:seed` (subjects, sections and the two dev accounts)
7. `npm install`
8. `npm run build` (or `npm run dev` while working)
9. Point your host at `public/` — with Herd the site is `http://ges-alems.test/`
10. Log in as `admin@gems-ames.test` or `teacher@gems-ames.test` with the passwords from step 4
11. Run `composer test` before opening a PR

### Updating an existing checkout

After pulling a slice that adds migrations or seed data, run:

```bash
php artisan migrate
php artisan db:seed
npm run build
```

`php artisan db:seed` is safe to re-run: lookup and reference data are
upserted, and the demo accounts are only created in `local`/`testing`.
Stop `npm run dev` before building if you want `public/build` to be used
for a handoff instead of the Vite dev server.

## Common commands

| Command                            | What it does                         |
| ---------------------------------- | ------------------------------------ |
| `composer test`                    | Pint check, PHPStan, then Pest       |
| `composer lint`                    | Auto-fix code style with Pint        |
| `npm run dev`                      | Vite dev server                      |
| `npm run types:check`              | `vue-tsc` type check                 |
| `php artisan migrate`              | Run migrations                       |
| `php artisan ams:load-legacy-dump` | Load the SQL dump into the legacy DB |
| `php artisan ams:import-legacy`    | Import the old data (safe to re-run) |

## School configuration

School year and terms live in `config/school.php`, driven by `.env`:

```dotenv
SCHOOL_NAME="GEMS-AMES"
SCHOOL_YEAR=2026-2027
```

Terms are `1st` (June - August), `2nd` (September - November),
`3rd` (December - April), plus the Summer label. The canonical enums live in
`app/Enums/`:

- `VerificationStatus` — the seven legacy statuses
- `GradeLevel` — `K`, `1`..`6`, with `fromLegacy()` for old spellings
- `Role` — Admin and Teacher only (D5)
- `Term` — 1..3 plus Summer

## Working in slices

Each slice is one branch and one PR. The slice checklist is the source of
truth; a slice merges only when every box is ticked, including tests and the
parity check against the old app.

Conventions agreed for the rebuild:

- Tables are plural `snake_case`; models are singular (`students`,
  `enrollments`, `App\Models\Student`).
- Admin routes live under `/admin/...`; teacher routes under `/teacher/...`.
- `students` holds identity; `enrollments` holds one row per student per school
  year (D1).
- Status and section live on the enrollment, not the student.
- No real student data in the repository, ever — seed with factories.

### Suggested lanes (3 people)

- **Lane A:** Slice 0 (foundations), Slice 1 (schema + import), Slice 11 (PDF),
  Slice 12 (hardening + cutover)
- **Lane B:** Slice 2 (auth), Slice 3 (public form), Slice 9 (dashboards),
  Slice 10 (masterlist)
- **Lane C:** Slices 4–8 (verification, sections, subjects, teachers,
  assignments)

Slice 0 and Slice 1 must merge before lanes B and C start.

## Legacy application

The old app and its database dump live in `legacy/` for reference only:

```
legacy/ams/                 old PHP application
legacy/ams/gem_db (1).sql   phpMyAdmin export
```

`legacy/` and `*.sql` are git-ignored. **Never commit real student data**,
including medical and special-needs records. Seed demo data with factories.

To load and import the old data locally:

```bash
php artisan ams:load-legacy-dump "legacy/ams/gem_db (1).sql"
php artisan ams:import-legacy --dry-run   # preview; rolls back
php artisan ams:import-legacy             # writes the import
```

The importer is idempotent (keyed by `legacy_key`) and writes a JSON reject
report to `storage/app/imports/`. By default it reads a local SQLite database at
`database/legacy.sqlite`; set `LEGACY_DB_CONNECTION=mysql` and the `LEGACY_DB_*`
variables in `.env` to import from a real MySQL database instead. Use
`--dump=` to load a dump as part of the import command, and `--report=` to
choose the report path.

Old typo'd columns are renamed during import: `ca_provice` →
`current_province`, `pi__attended_early_learning_program_name` →
`attended_early_learning_program_name`, `pa_zip_code` → `permanent_zip_code`.

## Production hardening

Medical and special-needs data is available only through the authenticated
verification and PDF routes for admins and teachers, and through the admin-only
masterlist export. Reads and exports of these fields are recorded in
`audit_logs` without copying the medical values into the log.

For production, set `APP_ENV=production`, `APP_DEBUG=false` and
`APP_TIMEZONE=Asia/Manila`, provide a unique `APP_KEY`, serve the app over
HTTPS, and set `SESSION_SECURE_COOKIE=true`. The `.env.example` uses
`APP_DEBUG=false` as the safe default; local developers can override it in
their untracked `.env`. Responses include baseline security headers
(`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
`Permissions-Policy`) and no longer advertise the PHP version. Public
registration is disabled: staff accounts are created by an admin or seeded
locally, and every admin/teacher route requires a verified email address.
Complete the backup/restore rehearsal, legacy-data reconciliation, staff
sign-off and rollback plan in the slice checklist before switching traffic.
