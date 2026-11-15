# Merit Datalight School Portal: Rebuild Plan (v2)

> Goal: rebuild the school management app in **plain Laravel + Blade**, with a **cleaner database**, a **simple flow for every user type**, and a **mobile-first UI** (bottom nav on phones). Ship fast: no CMS, no SPA, no over-engineering.

**Revision 2 changes**
- **Score formula is set by the admin**: one global default plus an optional per-class override, with each component's "out of" and % weight (§6.1).
- **No hard-coded term IDs**: reports follow the **active session and term** and find earlier terms by term number (§6.2).
- **Electives, absent and zero rules decided**: averages use only the subjects a student takes and the scores present (§6.3).
- **Results are visible by default** as soon as scores are entered, until an admin or director switches them off. The manual compile/publish step is gone (§5.1).
- **Signature uploads** for class teachers and heads, plus an optional school stamp (§8.5).

---

## 1. Scope at a glance

| Area | v1 (this rebuild) | Later |
|---|---|---|
| **Users** | Director, Admin, Staff, Student, **Parent** (new) | — |
| **Academics** | Sessions, 3 terms, sections (Nursery / Primary / JSS / SSS), classes, subjects, electives, grading scale | Timetable |
| **Exams** | **Admin-defined score formula** (global or per class), score entry per class + subject by the assigned teacher, ABS marking, attendance and remarks by the class teacher, automatic recalculation | Psychomotor/affective traits |
| **Reports** | Term report card (1st/2nd/3rd, with cumulative on 3rd) driven by the **active session/term**, PDF download, whole-class bulk print, broadsheet, **signatures + stamp** | SMS/email notifications |
| **Portals** | **Student dashboard** and **Parent dashboard** for viewing and downloading results | Fees, result-checker PINs |
| **Promotion** | End-of-session promotion with full class history kept | — |
| **Website** | Static marketing pages (Home, About, Admissions, Gallery, Contact) plus an admission enquiry form | — |

**Explicitly dropped:** the 20 `web_*` CMS tables, Radsystem's generated RBAC tables (`roles`, `permissions`), `plans`/`transactions` (no payment gateway is actually wired up), and the `exam_sheets`/`exam_sheet_performances` split.

---

## 2. What's wrong with the current app (why we rebuild)

These were found while reviewing the code. The new design fixes each one.

| # | Problem | Where | Fix in v2 |
|---|---|---|---|
| 1 | **Public routes leak data.** `/student-list` (all student names, emails, phones), `/card/view_first_report?adm_no=…` (any student's report), `/to_promote`, `/studentinclass` are registered **outside** the `auth` middleware group. | [routes/web.php:852-858](routes/web.php#L852-L858) | Every non-website route sits behind `auth` + role middleware, and report access goes through a policy. |
| 2 | Report lookup by admission no uses `substr($adm_no, -3)`, so it breaks after 999 students and lets anyone view any report by guessing. | [StudentDetailsController.php:165](app/Http/Controllers/StudentDetailsController.php#L165) | Students and parents log in. Admission no is a real column, not derived from the DB id. |
| 3 | **Hard-coded IDs in report views**: `session_id = 1`, `term_id = 5/6/7`, "2025/2026", re-open date, and class IDs 1,2,3,14,15,16 used to pick the school name. These must be edited by hand every term. | [view_third_report.blade.php:101](resources/views/pages/studentdetails/view_third_report.blade.php#L101), [:121](resources/views/pages/studentdetails/view_third_report.blade.php#L121), [:151](resources/views/pages/studentdetails/view_third_report.blade.php#L151), [:189-202](resources/views/pages/studentdetails/view_third_report.blade.php#L189-L202) | Report follows the **active session and term** set by the admin. Earlier terms are found by term number (1/2/3) within the same session. School name and signature come from the class's section (§6.2). |
| 4 | Third-term "weighted average" adds 3 terms but divides by `subjects × 100`, so a student averaging 70 shows **210%**. | [view_third_report.blade.php:339](resources/views/pages/studentdetails/view_third_report.blade.php#L339) | Cumulative average = weighted mean of the terms that actually have a score (§6.4). |
| 5 | First score saved for a student in a new term references undefined `$exam_sheet_id` (the new id is in `$examSheetId`), so the first save errors and teachers must save twice. Attendance is hard-coded to 20. | [ExamSheetsController.php:212-222](app/Http/Controllers/ExamSheetsController.php#L212-L222) | Single flat `scores` table, saved with one `upsert` per sheet. Attendance is entered by the class teacher. |
| 6 | **Promotion overwrites `student_details.class_id`**, so there is no class history and past reports read the student's *current* class. | [ClassesController.php:255](app/Http/Controllers/ClassesController.php#L255), [StudentDetailsController.php:295](app/Http/Controllers/StudentDetailsController.php#L295) | `enrollments` table: one row per student per session. Promotion creates next session's row. |
| 7 | Grading scale is hard-coded in the Blade view, and the `grades` table is unused. | [view_third_report.blade.php:278](resources/views/pages/studentdetails/view_third_report.blade.php#L278) | Grades read from the `grades` table, cached. |
| 8 | Report header says CA **30%** / Exam **70%**, but validation allows CA **40** / Exam **60**. The split is fixed in code. | [view_third_report.blade.php:163](resources/views/pages/studentdetails/view_third_report.blade.php#L163), [ExamSheetsController.php:163](app/Http/Controllers/ExamSheetsController.php#L163) | **Admin-defined score formula** (§6.1). Validation, score-sheet headers and report headers are all generated from it. |
| 9 | 3 queries per subject per student inside Blade loops (N+1); positions, class size and attendance show `--`/`Nill`. | report views | A `ResultCompiler` service recalculates a class automatically after each save, and the view just reads the stored values. |
| 10 | Signatures are fixed image files (`images/sec_sign.jpg`, `images/pry_sign.jpg`) baked into the view; no class teacher signature. | [view_third_report.blade.php](resources/views/pages/studentdetails/view_third_report.blade.php) | Uploaded signatures for class teachers and section heads, plus an optional school stamp (§8.5). |
| 11 | Duplicate/messy fields: `users.name` and `student_details.firstname/middlemane/lastname` (typo), and the academic `sessions` table collides with Laravel's own `sessions` table name. | models | One name source; table named `academic_sessions`. |

---

## 3. Tech stack

| Concern | Choice | Why |
|---|---|---|
| Framework | **Latest stable Laravel** (`composer create-project laravel/laravel meritdata-v2`), PHP 8.3+ | Plain Laravel, no generator |
| Views | **Blade + Blade components** | Fastest to build, no API layer |
| CSS / JS | **Tailwind CSS** (via Vite) + **Alpine.js** | Mobile nav, drawers, live score totals with no build complexity |
| Auth | Hand-rolled login (one controller), no public registration | Login by **email, phone or admission no**; admins create accounts |
| Roles | `role` enum column on `users` + Gates/Policies | 5 fixed roles; no need for a permissions package |
| PDF | `barryvdh/laravel-dompdf` (already in use) | A4 report cards |
| Excel/CSV | `spatie/simple-excel` | Student import, score import/export, broadsheet export with little code |
| Images | `intervention/image` (already in use) | Resize photos and signatures |
| Signature drawing | `signature_pad` (small JS library, optional) | Staff can sign with a finger on their phone instead of uploading |
| DB | MySQL 8 | As today |
| Dev | Laragon locally; new folder `c:\laragon\www\meritdata-v2`, new git repo | Old app keeps running until cut-over |

---

## 4. Roles and what each can do

| Capability | Director | Admin | Staff | Student | Parent |
|---|:-:|:-:|:-:|:-:|:-:|
| School settings, sessions, terms, **active session/term**, classes, subjects, grades | ✅ | ✅ | | | |
| **Score formulas** (global default and per-class override) | ✅ | ✅ | | | |
| Manage staff accounts and assignments | ✅ | ✅ | | | |
| Manage students and parents, elective registration, import CSV, print login slips | ✅ | ✅ | | | |
| Enter scores (only **their** class-subjects) | ✅ | ✅ | ✅ | | |
| Attendance and teacher remarks (only **their** class as class teacher) | ✅ | ✅ | ✅ | | |
| Broadsheet, print class reports | ✅ | ✅ | class teacher: own class | | |
| **Hide/show results** for a term or a class (shown by default) | ✅ | ✅ | | | |
| Lock scores for a class/term | ✅ | ✅ | | | |
| Head's (Principal/Head Teacher) remark | ✅ | ✅ | | | |
| Upload signatures | any staff, heads, stamp | any staff, heads, stamp | **own** | | |
| Promote students | ✅ | ✅ | | | |
| View/download report cards | all | all | own class | **own**, when visible | **own children**, when visible |

Implementation: `app/Enums/Role.php` (`Director`, `Admin`, `Staff`, `Student`, `Parent`), a `role:admin,director` middleware alias, and policies `ScorePolicy`, `TermResultPolicy`.

---

## 5. Main user flows

### 5.1 Term lifecycle (the core loop)

```mermaid
flowchart LR
    A[Admin: set active<br/>session & term] --> B[Teachers enter scores<br/>per class + subject]
    B --> C[Auto-recalculate class<br/>totals · averages · positions]
    C --> D[Report cards visible<br/>to students & parents]
    E[Class teacher:<br/>attendance + remarks] --> D
    F[Admin / Director:<br/>hide results · lock scores] -.-> D
```

- **No manual compile or publish step.** Every score save recalculates that class for that term (a class of 40 students × 15 subjects is about 600 rows, which is fast enough to do synchronously).
- **Visible by default.** Results appear on report cards as soon as a teacher saves scores. Admin/Director can switch visibility **off** for a whole term (master switch) or for one class, for example while exams are still running or results are being checked.
- Students/parents see results only when **both** the term switch and the class switch are on. When hidden, they see *"Results for this term are not available yet."* Staff, admins and directors can always preview.
- **Provisional label**: while a student still has registered subjects with no score, or a subject with some components blank, their report shows a small *"Provisional: some scores are still being entered"* note. It disappears automatically when everything is in.
- **Lock** (optional): admin/director can lock a class/term so teachers can no longer edit scores.

### 5.2 Start of a new session (wizard, admin)
1. **Create session** "2026/2027". The 3 terms are auto-created with dates.
2. **Promote**: for each class, list students with their cumulative average and a suggested action (`Promote → next class` / `Repeat` / `Graduate` / `Withdraw`). Admin adjusts and submits in bulk. This creates `enrollments` for the new session and never overwrites history.
3. **Assign** class teachers, subject teachers and SSS electives (copy from last session in one click).
4. **Set active** session and term. Every report, score sheet and dashboard switches to it automatically.
5. When a term's end date passes, the admin dashboard shows a banner, *"1st Term ended on 18 Dec. Switch to 2nd Term?"*, so moving on is one click.

### 5.3 Add students
- **Single**: form (bio, class, photo, parent phone/name, electives for SSS).
- **Bulk**: download the CSV template, fill it, upload, preview errors, import.
- The system generates the **admission no** (`MSDL/2026/0001`, prefix from settings), creates a student login with a random password, and creates or links the **parent** by phone number (one parent account sees all their children).
- **Print login slips** (one A4 page per class: name, admission no, temporary password). The user must change the password on first login.

### 5.4 Score entry (staff, the most-used screen)
1. Staff opens **My Subjects**: cards like *JSS 1A · Mathematics, 18/32 entered*.
2. Tap a card to open the score sheet for the **active term**. Column headers come from the class's formula, e.g. `1st CA /20 (20%) | 2nd CA /20 (20%) | Exam /100 (60%) | Total | Grade`. Total and grade update live (Alpine).
3. Each box accepts a **number** or **`ABS`** (typing `a` is enough) for a student who was absent for that test or exam. Leaving a box **blank** means "not entered yet". See §6.3 for how each is counted.
4. Elective subjects list **only the students registered** for that elective.
5. **Save all** (sticky button) sends one POST, runs one `upsert` in a transaction, then recalculates the class.
6. Also available: **Download sheet (Excel)** pre-filled with names, fill offline, **Upload**.
7. Validation: each value is between 0 and that component's "out of". The sheet is read-only when the class/term is locked.

### 5.5 Student and parent portal
- **Student home**: photo, class, active term, cards for each visible term result with **View** and **Download PDF**.
- **Parent home**: a card per child showing class and latest result. Tap through to the same result list.

---

## 6. Result rules

### 6.1 Score formula (set by the admin)

Admin → **Settings → Score formulas**.

- A **formula** has up to **4 components** in fixed slots: `ca1`, `ca2`, `ca3`, `exam`. Each has a **label** (e.g. "1st Test", "Assignment", "Exam"), an **"out of"** (what the teacher types the score out of) and a **weight %** (its share of the 100% subject total).
- Weights must add up to **100**. A weight of 0 disables the slot, and the column disappears everywhere.
- "Out of" can differ from the weight. Example: the exam is marked **out of 100** but is worth **60%**; the system scales it.
- **Subject total** (always out of 100): `Σ (score ÷ out_of × weight)` over enabled components.
- **Where it applies:**
  - One formula is the **global default** for all classes.
  - Any class can **override** it with another formula, for example Nursery on 40/60.
  - A **"Use for all classes in this section"** button sets the override for a whole section in one go.
- **Past reports never change.** When a term becomes active, each class gets a copy of its formula in `class_terms.scheme`. Editing a formula later asks *"Apply to the active term for the affected classes?"*. If yes, the copy for unlocked classes is updated and totals are recalculated from the raw scores. This is refused, with a list of rows, if existing scores exceed the new "out of" values. Earlier terms keep their copy.
- The formula page shows a live example: *"15/20, 14/20, 72/100 → 15 + 14 + 43.2 = 72.2"*.

Seeded formulas:

| Formula | Components | Use |
|---|---|---|
| **Standard (default)** | 1st CA /20 → 20%, 2nd CA /20 → 20%, Exam /60 → 60% | All classes unless overridden |
| CA 40 / Exam 60 | CA /40 → 40%, Exam /60 → 60% | Matches today's validation; legacy terms use this |
| CA 30 / Exam 70 | CA /30 → 30%, Exam /70 → 70% | Matches today's report header |

### 6.2 Active session and term (no hard-coded IDs)

- The admin sets the **active session and term** once (Settings, or the new-session wizard). It is stored in `settings` and read through one `CurrentTerm` service.
- Every screen defaults to the active term: score sheets, dashboards, results grid and report cards. Older terms are opened with a term picker (`?term=` on the URL), never by editing code.
- The report card works out everything from the `TermResult` it is given:

```php
$term     = $termResult->term;                    // e.g. 2026/2027 · 3rd term
$session  = $term->academicSession;               // "2026/2027" printed on report
$class    = $termResult->schoolClass;             // class AT THAT TIME (from enrollment), not today's class
$section  = $class->section;                      // school name, head title, head signature

// 1st and 2nd term of the SAME session, found by term number, never by id
$sessionTerms = Term::where('academic_session_id', $term->academic_session_id)
    ->get()->keyBy('term');                       // [1 => 1st, 2 => 2nd, 3 => 3rd]
$earlierTerms = $term->term === 3 ? $sessionTerms->only([1, 2]) : collect();

// Layout: 3rd term adds 1st/2nd/cumulative columns
$isThirdTerm = $term->term === 3;
```

- "End of: Third Term", the session name, *next term begins*, *days school opened* and the formula headers all come from `terms` / `class_terms` rows.
- **Guardrail:** no numeric IDs in views or services (code-review rule). A test seeds two sessions and checks that a 3rd-term report only pulls the 1st/2nd terms of its own session.

### 6.3 Which subjects count: electives, absent and zero

**Rule: a student's total and average are based only on the subjects they take and the scores that are present.**

| Situation | What the teacher does | Counted in average? | Report shows |
|---|---|---|---|
| **Core subject** (every student in the class takes it) | Enters scores | ✅ Yes | Scores |
| **Elective** (e.g. SSS Literature, Physics) | Admin registers which students take it; only they appear on the sheet | ✅ Only for registered students | Shown only for registered students |
| Elective the student **doesn't take** | Nothing (not on the sheet) | ❌ No | Not shown |
| Student **scored 0** | Types `0` | ✅ Yes, as 0 | `0` |
| Student **absent** for a test/exam they should have written | Types `ABS` in that box | ✅ Yes, that component counts as **0** | `ABS` in that column |
| Score **not entered yet**, or the student **joined late / is exempted** | Leaves the whole row blank | ❌ No | Subject hidden; report marked *Provisional* while the student has registered subjects still blank |
| **Some** components entered, others blank (e.g. CA done, exam not yet) | — | ✅ Yes, blank components count as 0 | Scores; report marked *Provisional* |

Why this approach:
- **ABS counts as 0** because the student was supposed to sit the paper. This is standard practice and stops students skipping exams to protect their average, while the report still tells parents *why* the score is low.
- **Blank means "not taken / not yet"**, so a missing score never silently drags an average down. The admin results grid shows exactly which rows are still blank, and the *Provisional* label warns parents until they're filled.
- **Electives use registration**, not blanks, so the progress grid can tell "not taking" apart from "not entered yet".

### 6.4 Calculations (in `ResultCompiler`, run automatically after every save)

| Value | Rule |
|---|---|
| Subject total | Formula in §6.1, out of 100, stored on `scores.total` (2 dp, shown to 1 dp) |
| Grade and remark | Lookup in `grades` by total (scale can differ per section) |
| Subjects counted | Subjects with at least one value or `ABS` (§6.3) |
| Term total | Sum of counted subject totals |
| **Term average (%)** | `term total ÷ subjects counted` |
| **Position in class** | Rank by term average among students with ≥ 1 counted subject; ties share a position (1, 2, 2, 4). Can be hidden with setting `show_position` |
| Subject position | Rank by subject total within the class (stored on `scores.position`) |
| Class highest / lowest / average per subject | One grouped query at render time |
| **3rd-term cumulative** (per subject) | Weighted mean of the 1st, 2nd and 3rd term totals **that exist**, using the formula's term weights (default equal 1:1:1). Weights are re-balanced when a term is missing, e.g. a student who joined in 2nd term averages 2 terms |
| **Cumulative average** (overall) | Mean of the per-subject cumulative values for subjects counted in the 3rd term |
| Promotion suggestion | Cumulative average ≥ `promotion_pass_mark` setting (default 40) |
| Teacher/head remark | Pre-filled from `comment_bank` by average range; editable |

Grading scale seeded from the current report:

| Range | Grade | Remark |
|---|---|---|
| 90–100 | AA | Distinction |
| 75–89 | A | Excellent |
| 65–74 | B1 | Very Good |
| 60–64 | B2 | Good |
| 50–59 | C | Credit |
| 40–49 | P | Pass |
| 0–39 | F | Fail |

---

## 7. Database design (new)

Conventions: `id` bigint PK, `timestamps()` on every table, foreign keys with `constrained()`, `softDeletes()` on people tables. Teacher references point to `users.id` to keep auth checks simple.

```mermaid
erDiagram
    users ||--o| staff : "profile"
    users ||--o| students : "login"
    users ||--o| guardians : "login"
    guardians }o--o{ students : guardian_student
    sections ||--o{ school_classes : has
    assessment_schemes ||--o{ school_classes : "override"
    school_classes ||--o{ class_subject : offers
    subjects ||--o{ class_subject : in
    students }o--o{ subjects : "student_subject (electives)"
    academic_sessions ||--|{ terms : has
    students ||--o{ enrollments : "1 per session"
    school_classes ||--o{ enrollments : ""
    students ||--o{ scores : ""
    terms ||--o{ scores : ""
    subjects ||--o{ scores : ""
    students ||--o{ term_results : "1 per term"
    terms ||--o{ class_terms : "1 per class"
    school_classes ||--o{ class_terms : ""
```

### 7.1 People

```text
users
  name                  string          -- display name (kept in sync from student/staff names)
  username              string unique   -- admission no (students), staff no (staff), phone (parents)
  email                 string null unique
  phone                 string null index
  password
  role                  enum: director, admin, staff, student, parent
  is_active             bool default true
  must_change_password  bool default true
  last_login_at         timestamp null
  remember_token

staff
  user_id               FK users unique
  staff_no              string unique
  title                 string null      -- Mr, Mrs, Dr
  gender                enum: male, female
  phone, address        string null
  qualification         string null
  date_joined           date null
  photo_path            string null
  signature_path        string null      -- private disk, see §8.5
  guarantor_info        text null

students
  user_id               FK users unique
  admission_no          string unique
  first_name, middle_name (null), last_name
  gender                enum: male, female
  date_of_birth         date null
  photo_path            string null
  religion, blood_group, genotype     string null
  address, state_of_origin, lga       string null
  admitted_on           date null
  status                enum: active, graduated, withdrawn  default active

guardians                                -- parents
  user_id               FK users null unique   -- null until given a login
  name, phone (unique), email null
  occupation, address   string null

guardian_student
  guardian_id, student_id   (unique pair)
  relationship          enum: father, mother, guardian
  is_primary            bool
```

### 7.2 Academic structure

```text
settings                                 -- key/value, cached forever, busted on save
  key unique, value text
  -- school_name, motto, address, phones, email, logo_path, school_stamp_path,
  -- admission_prefix, active_session_id, active_term_id, default_scheme_id,
  -- show_position, promotion_pass_mark

assessment_schemes                       -- the "score formula", managed by admin (§6.1)
  name                  string           -- "Standard 20/20/60"
  components            json             -- fixed keys ca1, ca2, ca3, exam:
                                         -- [{"key":"ca1","label":"1st CA","max":20,"weight":20},
                                         --  {"key":"ca2","label":"2nd CA","max":20,"weight":20},
                                         --  {"key":"exam","label":"Exam","max":100,"weight":60}]
                                         -- weights add up to 100; weight 0 / missing = slot hidden
  term_weights          json             -- 3rd-term cumulative weights, default {"1":1,"2":1,"3":1}
  -- the global default is settings.default_scheme_id

sections                                 -- replaces hard-coded class IDs
  name                  string           -- Nursery, Primary, Junior Secondary, Senior Secondary
  report_school_name    string           -- "MERIT DATALIGHT COLLEGE" / "Merit Datalight Nursery/Primary School"
  head_title            string           -- Principal / Head Teacher
  head_name             string null
  head_signature_path   string null      -- private disk, see §8.5
  sort_order            int

school_classes                           -- "class" is reserved in PHP; model = SchoolClass
  section_id            FK sections
  name                  string           -- "JSS 1A", "Primary 4"
  level                 tinyint          -- ordering
  next_class_id         FK school_classes null   -- default promotion target (null = graduating class)
  class_teacher_id      FK users null
  assessment_scheme_id  FK assessment_schemes null  -- null = use the global default
  is_active             bool

subjects
  name, code (unique), is_active

class_subject                            -- what each class offers and who teaches it
  school_class_id, subject_id   (unique pair)
  teacher_id            FK users null
  is_elective           bool default false
  sort_order            int              -- order on report card

student_subject                          -- elective registration only (core subjects need no rows)
  student_id, subject_id, academic_session_id   (unique together)

academic_sessions                        -- avoids clash with Laravel's `sessions` table
  name                  string unique    -- "2026/2027"
  starts_on, ends_on    date null

terms
  academic_session_id   FK
  term                  tinyint          -- 1, 2, 3  (logic uses this, never the id)
  starts_on, ends_on    date null
  next_term_begins_on   date null        -- printed on report
  days_opened           smallint null    -- "No. of times school opened"
  results_visible       bool default true   -- master switch for the whole term
  unique(academic_session_id, term)

enrollments                              -- class history: the fix for promotion
  student_id, academic_session_id   (unique pair)
  school_class_id       FK
  outcome               enum: promoted, repeated, graduated, withdrawn  null  -- set at session end
  index(academic_session_id, school_class_id)

grades
  section_id            FK sections null   -- null = applies to all sections
  min_score, max_score  decimal(5,2)
  grade                 string            -- AA, A, B1…
  remark                string            -- Distinction…

comment_bank                             -- auto remarks by average
  min_avg, max_avg      decimal(5,2)
  teacher_comment       string
  head_comment          string
```

### 7.3 Results

```text
class_terms                              -- one row per class per term, auto-created when a term becomes active
  term_id, school_class_id   (unique together)
  scheme                json             -- COPY of the formula used this term (past reports never change)
  class_teacher_id      FK users null    -- copy, so old reports keep the right teacher's name + signature
  results_visible       bool default true   -- admin/director can switch off per class
  scores_locked         bool default false
  computed_at           timestamp null

scores                                   -- one row per student × subject × term (flat!)
  term_id, student_id, subject_id   (unique together)
  school_class_id       FK               -- class at time of exam
  ca1, ca2, ca3, exam   decimal(5,2) null   -- raw values as typed (null = blank)
  absent                json null           -- components marked ABS, e.g. ["exam"]
  total                 decimal(5,2) null   -- weighted, out of 100; null = nothing entered
  position              smallint null       -- subject position, set by compiler
  entered_by, updated_by  FK users
  index(term_id, school_class_id, subject_id)

term_results                             -- one row per student × term (the report card header)
  term_id, student_id   (unique together)
  school_class_id       FK
  subjects_counted      tinyint
  total                 decimal(7,2)
  average               decimal(5,2)
  position              smallint null
  class_size            smallint
  cumulative_average    decimal(5,2) null  -- 3rd term only
  is_provisional        bool               -- some registered subjects still blank / partial
  times_present         smallint null      -- entered by class teacher
  teacher_remark        string null
  head_remark           string null
  index(term_id, school_class_id)
```

**Visibility check** (one place, in `TermResultPolicy`): staff/admin/director always; student/parent only if `terms.results_visible && class_terms.results_visible`.

### 7.4 Website

```text
enquiries                                -- contact + admission enquiries from the public site
  type                  enum: contact, admission
  name, phone, email (null)
  child_name, class_sought   string null  -- admission only
  message               text null
  handled_at            timestamp null
```

Plus Laravel defaults: `password_reset_tokens`, `sessions`, `cache`, `jobs`.

**Total: 21 app tables** (vs ~40 today).

---

## 8. Screens and mobile navigation

### 8.1 Layout rules
- **≥ md (tablet/desktop):** fixed left sidebar + top bar (school logo, active term badge "2026/2027 · 1st Term", user menu).
- **< md (phone):** top app bar (logo, term badge, avatar) + **bottom tab bar** with 4–5 role-specific items + **"More" drawer** (slide-up sheet) for the rest.
- Tables collapse into **stacked cards** on phones (`<x-table>` renders `<table>` on md+, cards below).
- Tap targets ≥ 44px, score inputs use `inputmode="decimal"` (and accept `ABS`), forms are single-column on phones.
- Sticky bottom action bar for Save on score and attendance sheets.

### 8.2 Bottom nav per role

| Role | Tab 1 | Tab 2 | Tab 3 | Tab 4 | Tab 5 |
|---|---|---|---|---|---|
| Director / Admin | Home | Students | Results | Classes | More ▸ (Staff, Subjects, Sessions, Score formulas, Promotion, Settings, Enquiries) |
| Staff | Home | My Subjects | My Class | Profile | — |
| Student | Home | Results | Profile | — | — |
| Parent | Children | Results | Profile | — | — |

```text
┌──────────────────────────────┐
│ [logo]  2026/27 · 1st   (AB) │  ← top app bar
├──────────────────────────────┤
│ JSS 1A · Mathematics         │
│ CA1 /20 · CA2 /20 · Exam /100│  ← from the class's formula
│ ┌──────────────────────────┐ │
│ │ Adebayo Tolu             │ │
│ │ [ 18 ] [ 15 ] [ 80 ] 81 A│ │  ← one card per student
│ └──────────────────────────┘ │
│ ┌──────────────────────────┐ │
│ │ Bello Aisha              │ │
│ │ [ 12 ] [ 14 ] [ABS ] 26 F│ │  ← ABS counts as 0
│ └──────────────────────────┘ │
│        [ Save all (32) ]     │  ← sticky save bar
├──────────────────────────────┤
│  🏠 Home  📚 Subjects  👥 Class  👤 │  ← bottom nav
└──────────────────────────────┘
```

### 8.3 Screen list

**Admin/Director**
- Dashboard: counts (students by section/gender, staff), active term (with "switch term" banner when it has ended), **results progress grid** (class × % entered, blank rows, visibility and lock toggles), recent enquiries.
- Students: list with filters (class, status, search), add/edit, import, login slips, profile (enrollment history, all term results).
- Staff: list, add/edit, assignments (class teacher, subjects), signature upload.
- Classes: list per section → class page (students, subjects + teachers, class teacher, **formula used**, **Electives tab**: students × elective subjects checkbox grid).
- Subjects; Sessions & Terms (set active, dates, days opened); **Score formulas**; Grades; Comment bank; Sections (school name on report, head name, **head signature**); Settings (school details, logo, **stamp**).
- Results: pick term (defaults to active) → class grid → **Broadsheet** (view + Excel), **Print class reports** (one PDF), **Head remarks** (bulk table), **Show/Hide** per class or whole term, **Lock/Unlock**, **Recalculate**.
- Promotion wizard; Enquiries inbox.

**Staff**
- Dashboard: my subjects with progress, my class summary.
- Score sheet (§5.4); Excel download/upload.
- My Class (class teacher): attendance + remarks sheet, class reports preview/print.
- Profile: password, photo, **my signature** (upload or draw).

**Student / Parent**
- Dashboard, Results list, Report card view (HTML) + PDF, Profile/change password.

### 8.4 Report card (one template for all terms)
`resources/views/reports/card.blade.php`, used for both the HTML view and dompdf. Everything comes from the `TermResult` (§6.2), with nothing hard-coded.
1. **Header**: logo, `section.report_school_name`, motto, address, phones, student photo.
2. **Student info**: name, admission no, class (at that time), gender, age, session, term.
3. **Attendance**: days opened (term), times present (term_results), next term begins.
4. **Subjects table**: Subject · *[one column per formula component, e.g. 1st CA (20%) · 2nd CA (20%) · Exam (60%)]* · Total · *[3rd term: 1st · 2nd · Cumulative]* · Class avg · Highest · Lowest · Position · Grade · Remark. Component values are shown weighted so they add up to the total; `ABS` shown where marked.
5. **Summary**: total, average %, subjects counted, position / class size (if enabled), cumulative average (3rd term), promotion status (3rd term), *Provisional* note if applicable.
6. **Grading key**, generated from `grades`.
7. **Remarks and signatures**: class teacher remark + name + **signature**; head's remark + `section.head_title` + **signature**; school **stamp** (if uploaded).
8. Bulk class PDF: loop cards with `page-break-after: always`.

### 8.5 Signatures and stamp

| Signature | Who uploads | Where | Shown on report |
|---|---|---|---|
| **Class teacher** | The staff member (Profile → My signature), or admin on the staff edit page | `staff.signature_path` | Beside the class teacher's remark. Uses the teacher copied to `class_terms`, so old reports keep the right signature after reassignment |
| **Head** (Principal / Head Teacher) | Admin/Director (Sections page), one per section | `sections.head_signature_path` | Beside the head's remark |
| **School stamp** (optional) | Admin/Director (Settings) | `settings.school_stamp_path` | Bottom of the report, near the head's signature |

- **Upload**: PNG or JPG, up to 1 MB, preview before saving. A note recommends signing in black ink on white paper, or using a transparent PNG.
- **Draw on phone** (optional): a signature pad canvas on the profile page, so staff sign with a finger and save it as PNG.
- **Processing**: resize to max 600 × 200 px with `intervention/image` and save as PNG with a random file name. The old file is deleted when replaced.
- **Storage and privacy**: kept on the **private** disk (`storage/app/private/signatures`), never under `public/`. The report card embeds them as base64 data URIs in both HTML and PDF, so there is no public URL to copy and dompdf needs no remote access.
- **Fallback**: if no signature is uploaded, the report shows a blank signature line.
- Legacy files `public/images/sec_sign.jpg` and `pry_sign.jpg` are imported as the Secondary and Primary head signatures (§11).

---

## 9. Code structure

```text
app/
  Enums/            Role, Gender, EnrollmentOutcome
  Models/           User, Staff, Student, Guardian, Section, SchoolClass, Subject,
                    ClassSubject, AssessmentScheme, AcademicSession, Term, ClassTerm,
                    Enrollment, Score, TermResult, Grade, CommentBank, Setting, Enquiry
  Services/
    CurrentTerm.php             -- active session/term from settings (§6.2)
    ScoreFormula.php            -- validates a formula, computes a subject total from raw values + ABS
    ResultCompiler.php          -- §6.4 rules for one class+term, in a DB transaction; called after every save
    ReportCardData.php          -- builds the array the report view needs (≤ 5 queries per class)
    PromotionService.php        -- creates next-session enrollments
    AdmissionNumber.php         -- prefix/year/sequence generator (locks row to avoid duplicates)
    StudentImporter.php         -- CSV → students + guardians + users
    SignatureStore.php          -- resize, save to private disk, return base64 for reports
  Policies/         ScorePolicy, TermResultPolicy, StudentPolicy
  Http/Controllers/
    Site/           PageController, EnquiryController
    Auth/           LoginController, PasswordController
    Admin/          DashboardController, StudentController, StaffController, ClassController,
                    ElectiveController, SubjectController, SessionController, TermController,
                    SchemeController, SectionController, GradeController, SettingController,
                    ResultController, PromotionController, EnquiryController
    Staff/          DashboardController, ScoreSheetController, ClassTeacherController
    Portal/         DashboardController, ResultController      -- student + parent
    ProfileController.php      -- password, photo, own signature
    ReportCardController.php   -- show / pdf / class-pdf, authorised by TermResultPolicy
resources/views/
  layouts/          app.blade.php (portal shell), site.blade.php (public website)
  components/       nav/sidebar, nav/bottom, nav/more-sheet, table, card, stat,
                    form/input, form/select, form/file, form/signature, flash, badge, empty
  site/ admin/ staff/ portal/ reports/
routes/web.php      -- grouped: site, auth, admin (role:director,admin), staff (role:staff,…), portal
database/
  migrations/       one per table, in dependency order
  seeders/          SettingsSeeder, SectionSeeder, SchemeSeeder, GradeSeeder, CommentBankSeeder, DirectorSeeder
  factories/        for demo data + tests
app/Console/Commands/
  ImportLegacy.php  -- §11
  CompileResults.php  -- results:compile {term?} {class?}  (bulk recalculation, defaults to active term)
```

### 9.1 Routes outline

```php
// Public website
Route::view('/', 'site.home'); Route::view('/about', 'site.about');
Route::view('/admissions', 'site.admissions'); Route::view('/gallery', 'site.gallery');
Route::view('/contact', 'site.contact');
Route::post('/enquiries', [EnquiryController::class, 'store'])->middleware('throttle:5,1');

// Auth
Route::get('/login', …); Route::post('/login', …)->middleware('throttle:10,1'); Route::post('/logout', …);

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('/dashboard', DashboardRedirect::class);   // sends each role to its home

    Route::get('profile', …); Route::put('profile', …);
    Route::put('profile/signature', …); Route::delete('profile/signature', …);

    Route::prefix('admin')->middleware('role:director,admin')->name('admin.')->group(function () {
        Route::resource('students', StudentController::class);
        Route::post('students/import', …); Route::get('students/slips/{class}', …);
        Route::resource('staff', StaffController::class);
        Route::put('staff/{staff}/signature', …);
        Route::resource('classes', ClassController::class);
        Route::get('classes/{class}/electives', …); Route::put('classes/{class}/electives', …);
        Route::resource('subjects', SubjectController::class);
        Route::resource('schemes', SchemeController::class);               // score formulas
        Route::put('schemes/{scheme}/default', …);                         // make global default
        Route::put('sections/{section}', …);                               // head name + signature
        Route::resource('sessions', SessionController::class);
        Route::put('active-term', …);                                      // set active session + term
        Route::get('results/{term?}', [ResultController::class, 'index']); // defaults to active term
        Route::put('results/{term}/visibility', …);                        // whole-term switch
        Route::put('results/{term}/{class}/visibility', …);
        Route::put('results/{term}/{class}/lock', …);
        Route::post('results/{term}/{class}/recalculate', …);
        Route::get('results/{term}/{class}/broadsheet', …);
        Route::get('promotion/{session}', …); Route::post('promotion/{session}', …);
        Route::get('settings', …); Route::put('settings', …);              // incl. logo + stamp
    });

    Route::prefix('staff')->middleware('role:staff,admin,director')->name('staff.')->group(function () {
        Route::get('subjects', …);                                   // my class-subjects (active term)
        Route::get('scores/{classSubject}', [ScoreSheetController::class, 'edit']);
        Route::put('scores/{classSubject}', [ScoreSheetController::class, 'update']);
        Route::get('scores/{classSubject}/export', …); Route::post('scores/{classSubject}/import', …);
        Route::get('my-class', …); Route::put('my-class', …);        // attendance + remarks
    });

    Route::prefix('portal')->middleware('role:student,parent')->name('portal.')->group(function () {
        Route::get('/', …); Route::get('results', …);
    });

    Route::get('report-cards/{termResult}', [ReportCardController::class, 'show']);
    Route::get('report-cards/{termResult}/pdf', [ReportCardController::class, 'pdf']);
});
```

---

## 10. Public website (no CMS)

- Static Blade pages with content written directly in the views. School name, phones, address and logo come from `settings`, so they're editable without code.
- Pages: **Home** (hero, why choose us, sections offered, testimonials, CTA), **About** (history, mission/vision, leadership), **Admissions** (process, requirements, enquiry form), **Gallery** (images from `public/images/gallery/*`, read with `File::files()`), **Contact** (map embed, form).
- Prominent **"Student / Parent Login"** button in the site header (replaces the insecure admission-no lookup).
- Enquiry form saves to `enquiries` and emails the school (queued if mail is configured, otherwise just saved). Includes a honeypot field and throttling, with no captcha package.
- SEO basics: per-page `<title>`/meta description, Open Graph image, `sitemap.xml` route.

---

## 11. Migrating data from the old database

`php artisan legacy:import`: reads from a second DB connection `legacy` (old DB name in `.env` as `LEGACY_DB_DATABASE`). It is **re-runnable** (truncates v2 tables first), so we can rehearse it and run it again at cut-over.

| Old table(s) | → New | Notes |
|---|---|---|
| `classes` (`name`, `type`) | `sections`, `school_classes` | Section from `type` / old class-ID groups; set `next_class_id` by hand after import |
| `subjects`, `class_subjects` | `subjects`, `class_subject` | Mark SSS electives by hand after import |
| `staff_classes` | `school_classes.class_teacher_id`, `class_subject.teacher_id` | Old model = teacher per class, so assign that teacher to all of the class's subjects |
| `users` (staff roles) + `staff_details` | `users` + `staff` | Keep password hashes, so staff keep their passwords |
| `users` (students) + `student_details` | `users` + `students` | Keep the old admission no format `MSDL00{id}` for existing students; new students use the new format |
| `parents` + `parentables` | `guardians` + `guardian_student` | Create parent logins by phone |
| `sessions`, `terms` | `academic_sessions`, `terms` | Map term name to `term` 1/2/3 |
| `exam_sheets` + `exam_sheet_performances` | `scores` (`ca_score→ca1`, `exam_score→exam`), `term_results` (`teacher_remark`, `present_count`), `class_terms` | Legacy `class_terms.scheme` = **CA 40 / Exam 60** formula, so old totals stay exactly as they were |
| `exam_sheets.class_id` per session | `enrollments` (past sessions) | Rebuilds class history; current session from `student_details.class_id` |
| `public/images/sec_sign.jpg`, `pry_sign.jpg` | `sections.head_signature_path` | Copied to the private disk |
| `grades` | (re-seeded) | Use the scale in §6.4 |
| `web_*`, `plans`, `transactions`, `roles`, `permissions`, `audits` | **not migrated** | |

After import: set the active session/term, run `results:compile` for every legacy term, then spot-check 5 students' report cards against the old printed ones.

---

## 12. Build plan (phases)

Rough estimates for one developer, in full working days. Each phase ends with something usable.

| Phase | Work | Est. |
|---|---|---|
| **0. Setup** | New Laravel project, Tailwind + Alpine via Vite, git repo, `.env`, base layout | 0.5 d |
| **1. Shell + auth** | Login (email/phone/admission no), logout, force password change, `Role` enum + middleware, **app layout with sidebar + mobile bottom nav + More sheet**, flash messages, Blade components | 1.5 d |
| **2. Academic setup** | Settings, sections, classes, subjects, class-subject + teacher assignment, sessions + terms (auto 3 terms, **set active**, end-of-term banner), **score formulas** (global + per-class, section bulk apply, live example), grades, comment bank, seeders | 2 d |
| **3. People** | Staff CRUD, student CRUD with photo, guardians (create/link by phone), enrollments, **elective registration grid**, admission no generator, CSV import with preview, login slips PDF, **signature upload/draw + stamp** | 2.5 d |
| **4. Score entry** | My Subjects, score sheet built from the formula (desktop table + mobile cards, live totals, `ABS` input, one-POST upsert, lock), Excel export/import, class teacher attendance + remarks | 2.5 d |
| **5. Results** | `ScoreFormula` + `ResultCompiler` + tests, auto-recalculate on save, progress grid, **visibility + lock toggles**, provisional flag, broadsheet + Excel, report card template driven by `TermResult` (HTML + PDF, signatures), bulk class PDF, head remarks | 2.5 d |
| **6. Portals** | Student dashboard + results, parent dashboard (children) + results, policies, profile/password | 1 d |
| **7. Promotion** | New-session wizard, promotion screen, `PromotionService` + tests | 1 d |
| **8. Website** | 5 static pages, enquiry form + inbox, SEO basics | 1.5 d |
| **9. Migrate + launch** | `legacy:import`, compile legacy terms, UAT with 1–2 teachers on phones, deploy, cut-over | 2 d |
| | **Total** | **≈ 17–18 days** |

### Must-have tests (Pest/PHPUnit, keep it small)
- `ScoreFormula`: weights must add to 100; scaling (exam /100 worth 60%); `ABS` = 0; disabled slots ignored.
- `ResultCompiler`: blank rows excluded, `ABS` and `0` counted, unregistered electives excluded, tie positions, provisional flag, cumulative with a missing term and custom term weights.
- **Active term**: a 3rd-term report picks the 1st/2nd terms of its **own** session (two sessions seeded); changing the active term changes the default everywhere.
- **Formula copy**: editing a formula doesn't change totals for a past term.
- `ScorePolicy`: a teacher can't save scores for a class-subject they don't teach; no saving when locked.
- `TermResultPolicy`: visible by default; hidden when the term or class switch is off; student sees only own; parent sees only linked children.
- `PromotionService`: creates enrollments, keeps the old ones, handles graduating classes.

---

## 13. Deployment

- Build assets locally (`npm run build`) and deploy `public/build`, since shared hosting usually has no Node.
- On the server: `composer install --no-dev -o`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan optimize`.
- `QUEUE_CONNECTION=sync` (nothing needs a worker in v1). Set `APP_DEBUG=false`.
- Make sure `storage/app/private` is **not** web-accessible (it isn't with a standard Laravel `public/` document root).
- Run v2 on a subdomain (e.g. `portal.<school-domain>`) for UAT while the old app keeps running. At cut-over: freeze score entry on the old app, run `legacy:import`, switch the domain.
- Daily DB backup (cPanel cron + `mysqldump`, or `spatie/laravel-backup` later). Include `storage/app/private` (signatures, photos) in backups.

---

## 14. Decisions

### Decided
| Topic | Decision |
|---|---|
| Score formula | Admin-defined. Global default plus optional per-class override (with section bulk apply). Up to 3 CAs + exam, each with "out of" and weight %. Copied per class per term so past reports never change (§6.1) |
| Term selection | Automatic from the **active session and term**. Earlier terms found by term number in the same session. No IDs in code (§6.2) |
| Electives / absent / zero | Average uses only the subjects taken and the scores present. Electives by registration; `ABS` and `0` count as 0; blank = not counted + *Provisional* label (§6.3) |
| Publishing | **Visible by default** as soon as scores are entered. Admin/Director can hide per term or per class, and lock scores (§5.1) |
| Signatures | Class teacher (own upload or draw), head per section, optional school stamp. Stored privately and embedded in reports (§8.5) |

### Defaults still open (change any time)
| Question | Default chosen | Change if… |
|---|---|---|
| Show class position on report? | Yes (`show_position` setting) | Some schools/states prefer no positions: toggle off |
| 3rd-term grade based on… | 3rd-term total (as today); cumulative average shown alongside | Grade on cumulative instead: one line in `ResultCompiler` |
| Class arms (JSS 1A / 1B) | Each arm is its own class row | — |
| Initial passwords | Random 6-character, printed on login slips, forced change | Use a fixed default if slips are impractical |

## 15. Later (not in v1)
- Withhold an individual student's result (e.g. unpaid fees, discipline).
- Psychomotor / affective traits on the report card.
- SMS/WhatsApp/email when results become visible.
- School fees and payment gateway (Paystack).
- Result-checker PIN cards.
- Daily attendance register, timetable, CBT.
