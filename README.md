# Merit Datalight School Portal (v2)

Plain Laravel + Blade rebuild of the school management app. The full design (database, roles, flows, result rules, build phases) is in [docs/REBUILD_PLAN.md](docs/REBUILD_PLAN.md).

## Stack

- Laravel 13, PHP 8.3, MySQL 8
- Blade, Tailwind CSS v4 and Alpine.js through Vite
- `barryvdh/laravel-dompdf` (report cards), `spatie/simple-excel` (CSV/Excel), `intervention/image` (photos, signatures)

## Local setup (Laragon)

```bash
composer install
cp .env.example .env
php artisan key:generate
# create the MySQL database `meritdata_v2` (utf8mb4_unicode_ci), then:
php artisan migrate
npm install
npm run dev        # or `npm run build`
```

In Laragon, click **Reload** (or restart Apache) once so it creates the `meritdata-v2.test` virtual host. Without Laragon, run `php artisan serve`.

The old app's database is reachable on the `legacy` connection (`LEGACY_DB_*` in `.env`) for `php artisan legacy:import` (plan §11).

## Layout

| Path | What |
|---|---|
| `resources/views/layouts/app.blade.php` | Portal shell: sidebar on md+, bottom tab bar on phones |
| `resources/views/layouts/site.blade.php` | Public website shell |
| `config/school.php` | Defaults for every school setting; values saved in Admin → Settings override them, and code reads `config('school.*')` |
| `app/Services/CurrentTerm.php` | The active session and term; activating a term copies each class's score formula into it |
| `app/Services/ScoreFormula.php` | Score-formula maths and checks (weights add up to 100, ABS, blank vs 0) |
| `public/images/` | Logo, slides, gallery |
| `storage/app/private/legacy/` | Old head signatures (`sec_sign.jpg`, `pry_sign.jpg`) for the legacy import; private, not committed |

## Demo accounts (local only)

`php artisan migrate:fresh --seed` seeds the four sections, three score formulas (Standard 20/20/60 is the default), the grading scale and comment bank, and a Director (`director`, password from `DIRECTOR_PASSWORD` in `.env`, must change it at first sign-in) and, in the `local` environment, one account per role from `DemoUserSeeder`, all with the password `password`: `admin`, `STF/0001`, `MSDL/2026/0001` (student), `08030000001` (parent). Locally it also adds the old app's 16 classes (KG 1 to SS 3) with subjects, sessions 2025/2026 and 2026/2027, and makes 2026/2027 1st Term active.

## Build phases

See plan §12. Done so far: **Phase 0: Setup**, **Phase 1: Shell + auth**, **Phase 2: Academic setup**, **Phase 3: People**, **Phase 4: Score entry**, **Phase 5: Results**, **Phase 6: Portals**, **Phase 7: Promotion**, **Phase 8: Website**, **Phase 9: Legacy import and launch guide** (see docs/DEPLOYMENT.md).
