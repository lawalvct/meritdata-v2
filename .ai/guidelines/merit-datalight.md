# Merit Datalight School Portal

- The whole design lives in `docs/REBUILD_PLAN.md`: schema (§7), roles (§4), flows (§5), result rules (§6), screens (§8), code layout (§9) and build phases (§12). Read the relevant section before building a feature, and follow it unless the user says otherwise.
- Plain Laravel + Blade + Tailwind v4 + Alpine. No SPA, no CMS, no permissions package: roles are the `App\Enums\Role` enum on `users.role`, enforced with `role:` middleware plus policies.
- Every route except the public website pages sits behind `auth` + role middleware. Report access always goes through `TermResultPolicy`.
- **Never hard-code record IDs** (session, term, class) in views or services. Read the active session and term from the `CurrentTerm` service, and find earlier terms by `terms.term` (1/2/3) within the same session.
- Score maths (formula scaling, `ABS`, blank vs 0, electives, positions, cumulative) belongs in `ScoreFormula` and `ResultCompiler`, follows §6, and is covered by tests. Views only read stored values.
- The academic session table is `academic_sessions` (Laravel owns `sessions`). The class model is `SchoolClass` (table `school_classes`).
- Signatures, the school stamp and the old head signatures live on the private disk (`storage/app/private`), never under `public/`. Reports embed them as base64 data URIs.
- Mobile first: phones get the bottom tab bar (`pb-nav md:pb-0` on content), tap targets ≥ 44px, and tables collapse to stacked cards below `md`. Brand colours are the `brand-*` scale and `sky-brand` in `resources/css/app.css`.
- School name, motto, address and phones come from `config/school.php` until the `settings` table exists (Phase 2); after that, read them from settings.
