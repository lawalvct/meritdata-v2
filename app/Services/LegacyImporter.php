<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\AcademicSession;
use App\Models\AssessmentScheme;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\CommentBankSeeder;
use Database\Seeders\GradeSeeder;
use Database\Seeders\SchemeSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One-off migration from the old Radsystem database (connection `legacy`) into this app (REBUILD_PLAN §11).
 * Re-runnable: it wipes the app's school data (enquiries are kept) and imports again.
 *
 * Decisions, all written to the report so nothing is silent:
 *  - A user is a student or staff member because they have a student_details or staff_details row;
 *    the old role column is unreliable.
 *  - Legacy terms become one per session per term number, found by name. Duplicate terms in a session
 *    merge into the one that has exam sheets.
 *  - Every legacy term used CA 40 / Exam 60, so imported terms get that formula copy and totals stay as before.
 *  - A 0 CA + 0 exam row is treated as "not entered". Attendance of 20 is the old hard-coded default and
 *    is imported as blank.
 */
class LegacyImporter
{
    /** @var array<string, int> */
    private array $stats = [];

    /** @var list<string> */
    private array $report = [];

    /** @var array<int, int> legacy subject id => new subject id */
    private array $subjectMap = [];

    /** @var array<int, int> legacy class id => new class id */
    private array $classMap = [];

    /** @var array<int, int> legacy user id => new student id */
    private array $studentMap = [];

    /** @var array<int, int> legacy user id => new user id (staff and admins) */
    private array $staffUserMap = [];

    /** @var array<int, int> legacy term id => new term id */
    private array $termMap = [];

    /** @var array<int, int> legacy session id => new session id */
    private array $sessionMap = [];

    public function __construct(private ResultCompiler $compiler, private CurrentTerm $currentTerm, private ImageStore $images) {}

    /**
     * @return array{stats: array<string, int>, report: list<string>}
     */
    public function run(string $legacySignaturesPath): array
    {
        $this->wipe();

        DB::transaction(function () use ($legacySignaturesPath): void {
            $this->classes();
            $this->subjects();
            $this->classSubjects();
            $this->staff();
            $this->students();
            $this->classTeachers();
            $this->sessionsAndTerms();
            $this->sheets();
            $this->inferElectives();
            $this->enrollmentOutcomes();
            $this->signatures($legacySignaturesPath);
        });

        $this->activateAndCompile();
        $this->verify();

        return ['stats' => $this->stats, 'report' => $this->report];
    }

    private function legacy(): ConnectionInterface
    {
        return DB::connection('legacy');
    }

    private function bump(string $key, int $by = 1): void
    {
        $this->stats[$key] = ($this->stats[$key] ?? 0) + $by;
    }

    private function note(string $line): void
    {
        $this->report[] = $line;
    }

    /**
     * Remove school data (not enquiries) and re-seed the fixed reference data.
     */
    private function wipe(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (['scores', 'term_results', 'class_terms', 'student_subject', 'guardian_student', 'guardians', 'enrollments', 'students', 'staff',
            'class_subject', 'school_classes', 'terms', 'academic_sessions', 'subjects', 'users', 'grades', 'comment_bank', 'sections', 'assessment_schemes', 'settings'] as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();
        Cache::forget(Setting::CACHE_KEY);

        foreach ([SettingsSeeder::class, SectionSeeder::class, SchemeSeeder::class, GradeSeeder::class, CommentBankSeeder::class] as $seeder) {
            app($seeder)->run();
        }

        Setting::applyToConfig();
    }

    private function classes(): void
    {
        $rows = $this->legacy()->table('classes')->get()->reject(fn ($row): bool => (bool) preg_match('/graduate/i', $row->name));

        $level = fn (string $name): int => match (true) {
            (bool) preg_match('/^KG\s*(\d)/i', $name, $m) => 10 + (int) $m[1],
            (bool) preg_match('/^Nur\w*\s*(\d)/i', $name, $m) => 20 + (int) $m[1],
            (bool) preg_match('/^Prep/i', $name) => 30,
            (bool) preg_match('/^BASIC\s*(\d)/i', $name, $m) => 40 + (int) $m[1],
            (bool) preg_match('/^JSS\s*(\d)/i', $name, $m) => 50 + (int) $m[1],
            (bool) preg_match('/^SS\s*(\d)/i', $name, $m) => 60 + (int) $m[1],
            default => 99,
        };

        $sectionFor = fn (string $name): string => match (true) {
            (bool) preg_match('/^(KG|Nur|Prep)/i', $name) => 'Nursery',
            (bool) preg_match('/^BASIC/i', $name) => 'Primary',
            (bool) preg_match('/^JSS/i', $name) => 'Junior Secondary',
            default => 'Senior Secondary',
        };

        $sections = Section::query()->pluck('id', 'name');
        $created = [];

        foreach ($rows->sortBy(fn ($row): int => $level($row->name))->values() as $index => $row) {
            $class = SchoolClass::query()->create([
                'section_id' => $sections[$sectionFor($row->name)],
                'name' => trim($row->name),
                'level' => $index + 1,
                'is_active' => true,
            ]);
            $this->classMap[$row->id] = $class->id;
            $created[] = $class;
        }

        // Promotion chain in level order; the last senior class graduates. Admins can change it.
        foreach ($created as $i => $class) {
            $next = $created[$i + 1] ?? null;
            $class->update(['next_class_id' => preg_match('/^SS\s*3/i', $class->name) ? null : $next?->id]);
        }

        $this->bump('classes', count($created));
        $this->note('Classes: promotion order was set automatically (KG 1 → … → SS 3, SS 3 graduates). Check each class\'s "Promotes to".');
    }

    private function subjects(): void
    {
        $byKey = [];
        $usedCodes = [];

        foreach ($this->legacy()->table('subjects')->orderBy('id')->get() as $row) {
            $clean = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[^\p{L}\p{N}\s\.\&\/\-]/u', '', (string) $row->name)));

            if ($clean === '' || preg_match('/^test/i', $clean)) {
                $this->note("Subject skipped: \"{$row->name}\" (test data).");

                continue;
            }

            $key = Str::upper($clean);

            if (isset($byKey[$key])) {
                $this->subjectMap[$row->id] = $byKey[$key];
                $this->bump('subjects_merged');

                continue;
            }

            $words = array_values(array_filter(preg_split('/[^A-Za-z0-9]+/', $clean) ?: []));
            // One short word (CRS, IRS) is its own code; other single words use their first 3 letters; phrases use initials.
            $base = Str::upper(count($words) === 1
                ? (strlen($words[0]) <= 4 ? $words[0] : substr($words[0], 0, 3))
                : implode('', array_map(fn (string $w): string => substr($w, 0, 1), $words)));
            $base = $base !== '' ? substr($base, 0, 8) : 'SUB';
            $code = $base;

            for ($n = 2; in_array($code, $usedCodes, true); $n++) {
                $code = substr($base, 0, 7).$n;
            }
            $usedCodes[] = $code;

            $subject = Subject::query()->create([
                'name' => preg_match('/[.\/&]/', $clean) || preg_match('/^[A-Za-z]{2,4}$/', $clean) ? $key : Str::title(Str::lower($clean)),
                'code' => $code,
            ]);

            $byKey[$key] = $subject->id;
            $this->subjectMap[$row->id] = $subject->id;
            $this->bump('subjects');
        }
    }

    private function classSubjects(): void
    {
        $order = [];

        foreach ($this->legacy()->table('class_subjects')->where('is_active', 'Yes')->orderBy('id')->get() as $row) {
            $classId = $this->classMap[$row->class_id] ?? null;
            $subjectId = $this->subjectMap[$row->subject_id] ?? null;

            if (! $classId || ! $subjectId) {
                continue;
            }

            $order[$classId] = ($order[$classId] ?? 0) + 1;

            if (DB::table('class_subject')->where(['school_class_id' => $classId, 'subject_id' => $subjectId])->doesntExist()) {
                DB::table('class_subject')->insert(['school_class_id' => $classId, 'subject_id' => $subjectId, 'is_elective' => false, 'sort_order' => $order[$classId], 'created_at' => now(), 'updated_at' => now()]);
                $this->bump('class_subjects');
            }
        }
    }

    private function staff(): void
    {
        $details = $this->legacy()->table('staff_details')->get()->keyBy('user_id');
        $studentUserIds = $this->legacy()->table('student_details')->pluck('user_id')->flip();
        $usedEmails = [];
        $staffCount = 0;
        $adminCount = 0;

        foreach ($this->legacy()->table('users')->orderBy('id')->get() as $user) {
            $detail = $details->get($user->id);
            $isStudent = $studentUserIds->has($user->id);

            if ($isStudent || ($user->account_status !== 'active' && ! $detail)) {
                continue;
            }

            if (! $detail && (int) $user->user_role_id !== 1 && (int) $user->user_role_id !== 4) {
                continue;
            }

            $role = (int) $user->user_role_id === 4 ? Role::Director : ($detail ? Role::Staff : Role::Admin);
            $staffNo = $detail ? sprintf('STF/%04d', ++$staffCount) : ((int) $user->id === 1 ? 'admin' : sprintf('ADM/%04d', ++$adminCount));

            $newUser = $this->makeUser($user, $staffNo, $role, $usedEmails, StudentRegistrar::normalizePhone((string) $user->phone) ?: null);

            if ($detail) {
                Staff::query()->create([
                    'user_id' => $newUser->id, 'staff_no' => $staffNo, 'gender' => strtolower((string) $detail->gender) === 'female' ? 'female' : 'male',
                    'address' => $detail->address ?: null, 'date_joined' => $detail->date_joined, 'guarantor_info' => $detail->guarantor_details ?: null,
                ]);
            }

            $this->staffUserMap[$user->id] = $newUser->id;
            $this->bump($detail ? 'staff' : 'admins');
        }

        $this->note('Staff and admins keep their old passwords. Their new sign-in is the email, or the staff number (STF/0001…) shown on the Staff page.');
    }

    private function students(): void
    {
        $users = $this->legacy()->table('users')->get()->keyBy('id');
        $usedEmails = DB::table('users')->whereNotNull('email')->pluck('email')->map(fn ($e) => Str::lower($e))->flip()->all();

        foreach ($this->legacy()->table('student_details')->orderBy('id')->get() as $detail) {
            $user = $users->get($detail->user_id);

            if (! $user) {
                $this->note("Student detail #{$detail->id} skipped: its user #{$detail->user_id} no longer exists.");

                continue;
            }

            $clean = fn (?string $v): string => in_array(Str::lower(trim((string) $v)), ['', 'null'], true) ? '' : trim((string) $v);
            [$first, $middle, $last] = [$clean($detail->firstname), $clean($detail->middlemane), $clean($detail->lastname)];

            // The old app printed "firstname middlename" and kept the surname in `firstname`.
            if ($last === '') {
                [$last, $first, $middle] = $middle === '' ? ['', $first, ''] : [$first, $middle, ''];
            }

            $admissionNo = 'MSDL00'.$detail->id;
            $newUser = $this->makeUser($user, $admissionNo, Role::Student, $usedEmails, null, trim("{$last} {$first} {$middle}"));

            $student = Student::query()->create([
                'user_id' => $newUser->id, 'admission_no' => $admissionNo, 'first_name' => $first, 'middle_name' => $middle ?: null, 'last_name' => $last,
                'gender' => match ($detail->gender) {
                    'Male' => 'male', 'Female' => 'female', default => null
                },
                'date_of_birth' => $detail->dob, 'address' => $detail->address ?: null, 'blood_group' => $detail->blood_group ?: null,
                'religion' => match ($detail->religion) {
                    'Christian' => 'Christianity', 'Islam' => 'Islam', 'Others' => 'Others', default => null
                },
                'status' => $this->classMap[$detail->class_id] ?? null ? 'active' : 'graduated',
            ]);

            $this->studentMap[$detail->user_id] = $student->id;
            $this->bump('students');
            $gender = $detail->gender;

            if (! in_array($gender, ['Male', 'Female'], true)) {
                $this->bump('students_without_gender');
            }
        }

        $this->note("Students: {$this->s('students_without_gender')} have no gender because the old data said \"Unknown\". Open each one to choose.");
        $this->note('Students keep their old passwords. Their sign-in is the admission number (MSDL00…) or their old email.');
    }

    /**
     * @param  array<string, int>  $usedEmails
     */
    private function makeUser(object $legacy, string $username, Role $role, array &$usedEmails, ?string $phone = null, ?string $name = null): User
    {
        $email = Str::lower(trim((string) $legacy->email));

        if ($email === '' || isset($usedEmails[$email]) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = null;
        } else {
            $usedEmails[$email] = 1;
        }

        return User::query()->create([
            'name' => $name !== null && $name !== '' ? $name : (trim((string) $legacy->name) ?: $username),
            'username' => $username, 'email' => $email, 'phone' => $phone,
            'password' => $legacy->password, 'role' => $role,
            'is_active' => $legacy->is_active === 'Yes', 'must_change_password' => false,
        ]);
    }

    private function classTeachers(): void
    {
        $latest = $this->legacy()->table('staff_classes')->where('is_active', 'Yes')->orderBy('updated_date')->get()->groupBy('class_id')->map->last();

        foreach ($latest as $legacyClassId => $row) {
            $classId = $this->classMap[$legacyClassId] ?? null;
            $teacherId = $this->staffUserMap[$row->user_id] ?? null;

            if (! $classId || ! $teacherId) {
                continue;
            }

            DB::table('school_classes')->where('id', $classId)->update(['class_teacher_id' => $teacherId]);
            DB::table('class_subject')->where('school_class_id', $classId)->update(['teacher_id' => $teacherId]);
            $this->bump('class_teachers');
        }

        $this->note('The old app assigned one teacher per class, so that teacher is now both class teacher and teacher of every subject in the class. Reassign subject teachers on each class page.');
    }

    private function sessionsAndTerms(): void
    {
        $sheetCounts = $this->legacy()->table('exam_sheets')->selectRaw('term_id, count(*) as n')->groupBy('term_id')->pluck('n', 'term_id');
        $terms = $this->legacy()->table('terms')->orderBy('id')->get();

        foreach ($this->legacy()->table('sessions')->orderBy('id')->get() as $session) {
            $name = preg_replace('/\s*[-–]\s*/', '/', trim($session->name));
            $new = AcademicSession::query()->create(['name' => $name]);
            $this->sessionMap[$session->id] = $new->id;
            $this->bump('sessions');

            $groups = $terms->where('session_id', $session->id)->groupBy(fn ($term): ?int => match (true) {
                (bool) preg_match('/first|1st/i', $term->name) => 1,
                (bool) preg_match('/second|2nd/i', $term->name) => 2,
                (bool) preg_match('/third|3rd/i', $term->name) => 3,
                default => null,
            });

            foreach ([1, 2, 3] as $number) {
                $group = $groups->get($number, collect());
                $canonical = $group->sortByDesc(fn ($t): int => (int) ($sheetCounts[$t->id] ?? 0))->first();
                $openCounts = $this->legacy()->table('exam_sheets')->whereIn('term_id', $group->pluck('id'))->pluck('open_count')->filter(fn ($v) => is_numeric($v) && (int) $v !== 20 && (int) $v > 0);

                $term = Term::query()->create([
                    'academic_session_id' => $new->id, 'term' => $number,
                    'starts_on' => $canonical?->term_start, 'ends_on' => $canonical?->term_end,
                    'days_opened' => $openCounts->isEmpty() ? null : (int) $openCounts->countBy()->sortDesc()->keys()->first(),
                ]);

                foreach ($group as $legacyTerm) {
                    $this->termMap[$legacyTerm->id] = $term->id;
                }

                if ($group->count() > 1) {
                    $this->note("Session {$name}, term {$number}: legacy terms #".$group->pluck('id')->implode(', #').' were merged (their names disagreed with their session).');
                }
            }

            foreach ($groups->get(null, collect()) as $unknown) {
                $this->note("Term #{$unknown->id} \"{$unknown->name}\" was not recognised as 1st/2nd/3rd and was skipped.");
            }
        }
    }

    private function sheets(): void
    {
        $scheme = AssessmentScheme::query()->where('name', 'CA 40 / Exam 60')->firstOrFail();
        $formula = new ScoreFormula($scheme->components);
        $this->legacyCurrent = $this->legacy()->table('student_details')->pluck('class_id', 'user_id')->all();
        $termSession = $this->legacy()->table('terms')->pluck('session_id', 'id');
        $offered = DB::table('class_subject')->get()->mapWithKeys(fn ($row): array => [$row->school_class_id.'-'.$row->subject_id => true])->all();
        $teachers = DB::table('school_classes')->pluck('class_teacher_id', 'id');
        $now = now();

        $sheets = $this->legacy()->table('exam_sheets')->orderBy('id')->get();
        $orphans = $sheets->reject(fn ($sheet): bool => isset($this->studentMap[$sheet->user_id]));

        if ($orphans->isNotEmpty()) {
            $this->bump('sheets_without_student', $orphans->count());
            $this->note("{$orphans->count()} exam sheets belong to ".$orphans->pluck('user_id')->unique()->count().' accounts that have no student record (only a login with no name). They were not imported. Legacy user ids: '.$orphans->pluck('user_id')->unique()->sort()->implode(', ').'.');
        }

        // One sheet per student per term: prefer the sheet in the student's current class, else the newest.
        $chosen = $sheets->filter(fn ($sheet): bool => isset($this->studentMap[$sheet->user_id]) && isset($this->termMap[$sheet->term_id]) && isset($this->classMap[$sheet->class_id]))
            ->groupBy(fn ($sheet): string => $sheet->user_id.'-'.$this->termMap[$sheet->term_id])
            ->map(function (Collection $group): object {
                if ($group->count() > 1) {
                    $this->bump('duplicate_sheets_resolved');
                }

                return $group->sortByDesc(fn ($s): int => $s->id)->sortByDesc(fn ($s): int => (int) ($s->class_id === ($this->legacyCurrent[$s->user_id] ?? null)))->first();
            });

        $performances = $this->legacy()->table('exam_sheet_performances')->whereIn('exam_sheet_id', $chosen->pluck('id'))->orderBy('id')->get()->groupBy('exam_sheet_id');
        $classTermsDone = [];
        $scoreRows = [];
        $seen = [];
        $sessionClass = [];

        foreach ($chosen as $sheet) {
            $termId = $this->termMap[$sheet->term_id];
            $classId = $this->classMap[$sheet->class_id];
            $studentId = $this->studentMap[$sheet->user_id];
            $this->chosenSheets[$sheet->id] = [$studentId, $termId, $classId];
            $sessionId = $this->sessionMap[$termSession[$sheet->term_id] ?? 0] ?? null;

            if (! isset($classTermsDone[$termId.'-'.$classId])) {
                ClassTerm::query()->create(['term_id' => $termId, 'school_class_id' => $classId, 'scheme' => $scheme->components, 'class_teacher_id' => $teachers[$classId] ?? null]);
                $classTermsDone[$termId.'-'.$classId] = true;
                $this->bump('class_terms');
            }

            $present = is_numeric($sheet->present_count) && (string) $sheet->present_count !== (string) $sheet->open_count && (int) $sheet->present_count !== 20 ? (int) $sheet->present_count : null;

            DB::table('term_results')->insert([
                'term_id' => $termId, 'student_id' => $studentId, 'school_class_id' => $classId,
                'times_present' => $present, 'teacher_remark' => $sheet->teacher_remark ?: null, 'head_remark' => $sheet->director_comment ?: null,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            if ($sessionId) {
                $sessionClass[$sessionId][$studentId][$termId] = $classId;
            }

            foreach ($performances->get($sheet->id, collect()) as $row) {
                $subjectId = $this->subjectMap[$row->subject_id] ?? null;
                $key = $termId.'-'.$studentId.'-'.$subjectId;

                if (! $subjectId || isset($seen[$key])) {
                    $this->bump($subjectId ? 'duplicate_subject_rows' : 'rows_unknown_subject');

                    continue;
                }

                if ((float) $row->ca_score === 0.0 && (float) $row->exam_score === 0.0) {
                    $this->bump('blank_rows_skipped');

                    continue;
                }

                $seen[$key] = true;

                if (! isset($offered[$classId.'-'.$subjectId])) {
                    $offered[$classId.'-'.$subjectId] = true;
                    DB::table('class_subject')->insert(['school_class_id' => $classId, 'subject_id' => $subjectId, 'is_elective' => false, 'sort_order' => 99, 'created_at' => $now, 'updated_at' => $now]);
                    $this->bump('class_subjects_added_from_scores');
                }

                $total = $formula->total(['ca1' => (float) $row->ca_score, 'exam' => (float) $row->exam_score]);

                if (abs($total - (float) $row->total) > 0.05) {
                    $this->bump('total_mismatches');
                }

                $scoreRows[] = [
                    'term_id' => $termId, 'student_id' => $studentId, 'subject_id' => $subjectId, 'school_class_id' => $classId,
                    'ca1' => (float) $row->ca_score, 'exam' => (float) $row->exam_score, 'total' => $total,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }

            if (count($scoreRows) >= 1000) {
                DB::table('scores')->insert($scoreRows);
                $this->bump('scores', count($scoreRows));
                $scoreRows = [];
            }
        }

        if ($scoreRows !== []) {
            DB::table('scores')->insert($scoreRows);
            $this->bump('scores', count($scoreRows));
        }

        $this->note("Scores: {$this->s('blank_rows_skipped')} rows with 0 CA and 0 exam were treated as \"not entered\" and left out. {$this->s('total_mismatches')} rows had a legacy total that differed from CA + exam; the new total is CA + exam.");
        $this->note('Attendance: the old app defaulted to 20 days, so those values were imported as blank. Only differing values were kept.');

        $this->enrollments($sessionClass);
    }

    /** @var array<int, int> */
    private array $legacyCurrent = [];

    /** @var array<int, array{0: int, 1: int, 2: int}> legacy sheet id => [student, term, class] */
    private array $chosenSheets = [];

    /**
     * Class history from the sheets (last term of each session), then the current session from student_details.
     *
     * @param  array<int, array<int, array<int, int>>>  $sessionClass  session => student => term => class
     */
    private function enrollments(array $sessionClass): void
    {
        $now = now();
        $currentSession = $this->legacy()->table('sessions')->where('is_active', 'Yes')->orderByDesc('id')->value('id');
        $rows = [];

        foreach ($sessionClass as $sessionId => $students) {
            foreach ($students as $studentId => $terms) {
                $rows["{$studentId}-{$sessionId}"] = ['student_id' => $studentId, 'academic_session_id' => $sessionId, 'school_class_id' => $terms[max(array_keys($terms))], 'created_at' => $now, 'updated_at' => $now];
            }
        }

        if ($currentSession) {
            $current = $this->sessionMap[$currentSession];

            foreach ($this->legacy()->table('student_details')->get() as $detail) {
                $studentId = $this->studentMap[$detail->user_id] ?? null;
                $classId = $this->classMap[$detail->class_id] ?? null;

                if ($studentId && $classId) {
                    $rows["{$studentId}-{$current}"] = ['student_id' => $studentId, 'academic_session_id' => $current, 'school_class_id' => $classId, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }

        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            DB::table('enrollments')->insert($chunk);
        }

        $this->bump('enrollments', count($rows));
    }

    /**
     * A subject that fewer than 80% of a class's students were scored in (in a session) is an elective;
     * the students who were scored are registered for it. Replaces the "mark electives by hand" step.
     */
    private function inferElectives(): void
    {
        $now = now();

        $scored = DB::table('scores')->join('terms', 'terms.id', '=', 'scores.term_id')
            ->select('scores.student_id', 'scores.subject_id', 'scores.school_class_id', 'terms.academic_session_id')->distinct()->get()
            ->groupBy(fn ($s): string => $s->academic_session_id.'-'.$s->school_class_id.'-'.$s->subject_id);

        // Students who were scored in anything that session: the fair base for "most of the class takes it".
        $scoredAny = DB::table('scores')->join('terms', 'terms.id', '=', 'scores.term_id')
            ->selectRaw('terms.academic_session_id as session_id, scores.school_class_id as class_id, count(distinct scores.student_id) as n')
            ->groupBy('terms.academic_session_id', 'scores.school_class_id')->get()
            ->mapWithKeys(fn ($row): array => [$row->session_id.'-'.$row->class_id => (int) $row->n])->all();

        $electives = [];
        $registrations = [];

        foreach ($scored as $key => $rows) {
            [$sessionId, $classId, $subjectId] = array_map('intval', explode('-', $key));
            $classSize = $scoredAny[$sessionId.'-'.$classId] ?? 0;

            if ($classSize >= 5 && $rows->count() / $classSize < 0.8) {
                $electives[$classId.'-'.$subjectId] = [$classId, $subjectId];
            }
        }

        // Once a class subject is an elective, register everyone who was scored in it, in every session.
        foreach ($scored as $key => $rows) {
            [$sessionId, $classId, $subjectId] = array_map('intval', explode('-', $key));

            if (isset($electives[$classId.'-'.$subjectId])) {
                foreach ($rows as $row) {
                    $registrations[$row->student_id.'-'.$subjectId.'-'.$sessionId] = ['student_id' => $row->student_id, 'subject_id' => $subjectId, 'academic_session_id' => $sessionId, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }

        foreach ($electives as [$classId, $subjectId]) {
            DB::table('class_subject')->where(['school_class_id' => $classId, 'subject_id' => $subjectId])->update(['is_elective' => true]);
        }

        foreach (array_chunk(array_values($registrations), 500) as $chunk) {
            DB::table('student_subject')->insert($chunk);
        }

        $this->bump('electives_inferred', count($electives));
        $this->bump('elective_registrations', count($registrations));
        $this->note('Electives were inferred from who was actually scored: '.count($electives).' class subjects are electives and '.count($registrations).' registrations were created. Review them on each class\'s Electives page.');
    }

    private function enrollmentOutcomes(): void
    {
        $sessions = DB::table('academic_sessions')->orderBy('name')->pluck('id')->values();
        $byStudent = DB::table('enrollments')->get()->groupBy('student_id');

        foreach ($byStudent as $rows) {
            $rows = $rows->sortBy(fn ($row): int => $sessions->search($row->academic_session_id))->values();

            foreach ($rows as $i => $row) {
                $next = $rows[$i + 1] ?? null;

                if ($next) {
                    DB::table('enrollments')->where('id', $row->id)->update(['outcome' => $next->school_class_id === $row->school_class_id ? 'repeated' : 'promoted']);
                }
            }
        }
    }

    private function signatures(string $path): void
    {
        foreach (['sec_sign.jpg' => ['Junior Secondary', 'Senior Secondary'], 'pry_sign.jpg' => ['Nursery', 'Primary']] as $file => $sections) {
            $full = rtrim($path, '/\\').DIRECTORY_SEPARATOR.$file;

            if (! is_file($full)) {
                $this->note("Head signature {$file} not found in {$path}; upload signatures on each section.");

                continue;
            }

            foreach ($sections as $name) {
                $stored = $this->images->storeSignature((string) file_get_contents($full));
                Section::query()->where('name', $name)->update(['head_signature_path' => $stored]);
            }
        }
    }

    private function activateAndCompile(): void
    {
        $session = $this->legacy()->table('sessions')->where('is_active', 'Yes')->orderByDesc('id')->first();

        if ($session) {
            $newSession = $this->sessionMap[$session->id];
            $perTerm = DB::table('class_terms')->join('terms', 'terms.id', '=', 'class_terms.term_id')->where('terms.academic_session_id', $newSession)
                ->selectRaw('terms.id as id, terms.term as number, count(distinct class_terms.school_class_id) as classes')->groupBy('terms.id', 'terms.term')->get();

            $term = Term::query()->find(optional($perTerm->where('classes', '>=', 8)->sortByDesc('number')->first())->id)
                ?? Term::query()->where('academic_session_id', $newSession)->where('term', 1)->first();

            if ($term) {
                $this->currentTerm->activate($term);
                $this->note("Active term set to {$term->fresh()->load('academicSession')->label} (the latest term of the active session with results for most classes). Change it under Sessions & terms.");
            }
        }

        foreach (Term::query()->get() as $term) {
            $this->bump('classes_compiled', $this->compiler->compileTerm($term));
        }
    }

    /**
     * Compare each imported term total with the sum of the old per-subject totals for the same sheet
     * (the old exam_sheets.total_score column is mostly 0, so it cannot be used).
     */
    private function verify(): void
    {
        $legacySums = $this->legacy()->table('exam_sheet_performances')
            ->whereIn('exam_sheet_id', array_keys($this->chosenSheets))
            ->whereRaw('NOT (ca_score = 0 AND exam_score = 0)')
            ->selectRaw('exam_sheet_id, sum(ca_score + exam_score) as total')->groupBy('exam_sheet_id')->pluck('total', 'exam_sheet_id');

        $mismatches = 0;
        $checked = 0;

        foreach ($this->chosenSheets as $sheetId => [$studentId, $termId]) {
            $result = DB::table('term_results')->where(['student_id' => $studentId, 'term_id' => $termId])->first();

            if (! $result) {
                continue;
            }

            $checked++;

            if (abs((float) $result->total - (float) ($legacySums[$sheetId] ?? 0)) > 0.5) {
                $mismatches++;

                if ($mismatches <= 6) {
                    $this->note("  e.g. legacy sheet #{$sheetId}: old marks add up to ".(float) ($legacySums[$sheetId] ?? 0).', new total is '.(float) $result->total.' ('.$result->subjects_counted.' subjects counted).');
                }
            }
        }

        $this->bump('verified_sheets', $checked);
        $this->bump('verify_total_differences', $mismatches);
        $this->note("Verification: {$checked} term totals compared with the sum of the old per-subject marks; {$mismatches} differ by more than half a mark.");
    }

    private function s(string $key): int
    {
        return $this->stats[$key] ?? 0;
    }

    /**
     * Write the report to storage/app/private/legacy-import-report.txt.
     */
    public function saveReport(): string
    {
        $lines = ['Legacy import report ('.now()->toDateTimeString().')', '', 'Counts:'];

        foreach ($this->stats as $key => $value) {
            $lines[] = "  {$key}: {$value}";
        }

        $lines[] = '';
        $lines[] = 'Notes:';

        foreach ($this->report as $line) {
            $lines[] = '  - '.$line;
        }

        Storage::disk('local')->put('legacy-import-report.txt', implode("\n", $lines)."\n");

        return storage_path('app/private/legacy-import-report.txt');
    }
}
