# Deployment and launch guide

For the shared-hosting (cPanel) launch described in REBUILD_PLAN §13, plus the cut-over from the old app (§11).

## 1. Build on your computer (the server has no Node)

```bash
npm ci
npm run build          # creates public/build, which must be uploaded
composer install --no-dev -o
```

Upload the project (including `public/build` and `vendor/`) to the server, **excluding** `.env`, `node_modules`, `tests`, `storage/logs/*` and `storage/app/private/*`.

## 2. Server set-up (one time)

1. PHP 8.3+, MySQL 8, with the `pdo_mysql`, `mbstring`, `gd`, `intl`, `zip`, `fileinfo` and `exif` extensions.
2. Point the domain (or subdomain, e.g. `portal.<school-domain>`) at the project's **`public/`** folder. `storage/app/private` must never be reachable from the web: with `public/` as the document root it is not.
3. Create an empty MySQL database and user. Copy `.env.example` to `.env` and set:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portal.example.com
APP_TIMEZONE=Africa/Lagos

DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...

QUEUE_CONNECTION=sync          # no worker needed
SESSION_DRIVER=database
CACHE_STORE=database

# Real email, so website enquiries reach the school office (MAIL_MAILER=log only writes to a file)
MAIL_MAILER=smtp
MAIL_HOST=...  MAIL_PORT=587  MAIL_USERNAME=...  MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"

DIRECTOR_PASSWORD=             # leave empty: a random password is printed once
```

4. Run once, from the project folder:

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force      # sections, formulas, grading scale, comment bank, the Director
php artisan storage:link         # not strictly needed; only for the public logo folder
php artisan optimize
```

`db:seed` does **not** create demo accounts outside the `local` environment. Note the Director password it prints, sign in as `director`, and choose a new password.

## 3. Cut-over from the old app

Do this at a quiet time, e.g. a weekend between terms.

1. **Freeze** score entry on the old app (tell teachers).
2. **Copy the old database** to the new server as a second database, and put its name in `.env`:

   ```ini
   LEGACY_DB_DATABASE=old_database_name
   LEGACY_DB_USERNAME=...   LEGACY_DB_PASSWORD=...
   ```
3. Put the two old head signature files (`sec_sign.jpg`, `pry_sign.jpg`) in `storage/app/private/legacy/`.
4. Import (this **wipes the new app's school data first**, so only run it before real use begins; enquiries are kept):

   ```bash
   php artisan legacy:import
   ```

   It asks for confirmation, only *reads* the old database, takes about 30 seconds, and writes a report to `storage/app/private/legacy-import-report.txt`. It can be re-run to rehearse; run it on a copy first.
5. Read the report (see "What the import decides" below) and work through the review list.
6. Switch the domain to the new app. Keep the old app available read-only for a few weeks.

Never run `legacy:import` again after real use has started: it would delete everything entered since.

## 4. What the import decides

All of this is also written to the report file.

- **Who is a student or staff member** comes from the `student_details` / `staff_details` rows, not the old role column (47 students were tagged Admin).
- **Logins keep working.** Old password hashes are kept, nobody is forced to change them. Students sign in with the admission number (`MSDL00` + their number) or old email; staff with their email or staff number (`STF/0001…`); the old `admin` account stays `admin`.
- **Names:** the old app kept the surname in the first-name box and wrote the text "null" as the last name. They are remapped so reports show the same name order as before.
- **Gender:** about 120 students had "Unknown". They are imported blank, never guessed; open each to choose one (the edit form requires it).
- **Terms:** merged by name within each session. The 2024/2025 1st Term was mis-labelled "2023-2024" and had an empty twin; both merge into one term.
- **Formula:** every old term used CA 40 / Exam 60, so imported terms keep that formula and all totals are exactly as before. (Verified: every imported term total equals the sum of the old per-subject marks.)
- **Blank rows:** score rows with 0 CA and 0 exam were treated as "not entered" and left out.
- **Duplicate sheets:** a student with two sheets in one term (two classes) keeps the one in their current class.
- **Attendance:** the old default of 20 days was imported as blank; only real values were kept.
- **Electives** were inferred from who was actually scored (a subject taken by under 80% of the scored students in a class). Review each class's Electives page.
- **Teachers:** the old app had one teacher per class, so that teacher became the class teacher and the teacher of every subject in the class. Reassign subject teachers on each class page.
- **Promotion order** is set automatically (KG 1 → … → SS 3, SS 3 graduates). Check each class's "Promotes to" before the first promotion.
- **Not imported:** 119 exam sheets belonging to 43 login accounts that have no student record (no name, only a login). The report lists their old user ids. Also not migrated: the old CMS tables, plans/transactions, roles/permissions, student photos (only 3 existed) and parents (the old app had none; add parents with the student's parent phone).

## 5. Checks after the import

1. Open the Results page: every class has a card for each term.
2. Open 5 students' report cards (different classes, one in 3rd term) and compare with the old printed reports: subject scores, totals, grades.
3. Print one class's reports as PDF and check the layout.
4. Check Settings → school details, logo, grading scale; upload the school stamp and any missing head/teacher signatures.
5. Sessions & terms: confirm the **active term** (the import chooses the latest term of the active session that has results for most classes) and fill in each term's dates, days opened and next-term date.
6. Test sign-in on a phone as a student, a teacher and an admin.

## 6. Backups

- Daily database dump (cPanel cron + `mysqldump`).
- Include `storage/app/private` (signatures, photos, stamp) in backups.
- After each term closes, download the broadsheets (Results → Broadsheet → Download Excel) as an extra copy.

## 7. Routine commands

| What | Command |
|---|---|
| Recalculate every class for the active term | `php artisan results:compile` |
| Recalculate one term / class | `php artisan results:compile {termId} {classId}` |
| Clear caches after a deploy | `php artisan optimize:clear && php artisan optimize` |
| Update after new code | `php artisan migrate --force && php artisan optimize` |
