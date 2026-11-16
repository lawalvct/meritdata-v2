<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\LegacyImporter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Runs the importer against a tiny in-memory copy of the old schema that contains the real database's quirks:
 * wrong roles, "null" surnames, duplicate terms and subjects, duplicate sheets, blank 0/0 rows, orphan sheets.
 */
class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private array $result;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('legacy');
        $this->buildLegacy();

        $this->result = app(LegacyImporter::class)->run(storage_path('app/nonexistent'));
    }

    private function buildLegacy(): void
    {
        $s = Schema::connection('legacy');
        $s->create('users', fn (Blueprint $t) => [$t->id(), $t->string('email')->nullable(), $t->string('name')->nullable(), $t->string('phone')->nullable(), $t->string('password'), $t->string('is_active'), $t->string('account_status'), $t->integer('user_role_id')]);
        $s->create('student_details', fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->string('firstname'), $t->string('middlemane')->nullable(), $t->string('lastname')->nullable(), $t->string('gender'), $t->date('dob')->nullable(), $t->integer('class_id'), $t->string('religion')->nullable(), $t->string('address')->nullable(), $t->string('blood_group')->nullable()]);
        $s->create('staff_details', fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->string('gender'), $t->string('address')->nullable(), $t->text('guarantor_details')->nullable(), $t->date('date_joined')->nullable()]);
        $s->create('staff_classes', fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->integer('class_id'), $t->string('is_active'), $t->timestamp('updated_date')->nullable()]);
        $s->create('classes', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        $s->create('subjects', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        $s->create('class_subjects', fn (Blueprint $t) => [$t->id(), $t->integer('class_id'), $t->integer('subject_id'), $t->string('is_active')]);
        $s->create('sessions', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('is_active')]);
        $s->create('terms', fn (Blueprint $t) => [$t->id(), $t->integer('session_id'), $t->string('name'), $t->date('term_start')->nullable(), $t->date('term_end')->nullable()]);
        $s->create('exam_sheets', fn (Blueprint $t) => [$t->id(), $t->integer('session_id'), $t->integer('term_id'), $t->integer('class_id'), $t->integer('user_id'), $t->string('present_count')->nullable(), $t->string('open_count')->nullable(), $t->string('teacher_remark')->nullable(), $t->string('director_comment')->nullable(), $t->integer('total_score')->nullable()]);
        $s->create('exam_sheet_performances', fn (Blueprint $t) => [$t->id(), $t->integer('exam_sheet_id'), $t->integer('subject_id'), $t->decimal('ca_score', 10, 2), $t->decimal('exam_score', 10, 2), $t->decimal('total', 10, 2)]);

        $l = DB::connection('legacy');
        $hash = Hash::make('oldpass');

        $l->table('classes')->insert([['id' => 1, 'name' => 'JSS 1'], ['id' => 2, 'name' => 'JSS 2'], ['id' => 3, 'name' => 'SS_GRADUATE']]);
        $l->table('subjects')->insert([['id' => 1, 'name' => 'MATHEMATICS'], ['id' => 2, 'name' => 'Mathematics'], ['id' => 3, 'name' => 'CRS'], ['id' => 4, 'name' => 'Test2Subject'], ['id' => 5, 'name' => 'Biology']]);
        $l->table('class_subjects')->insert([['class_id' => 1, 'subject_id' => 1, 'is_active' => 'Yes'], ['class_id' => 1, 'subject_id' => 3, 'is_active' => 'Yes'], ['class_id' => 1, 'subject_id' => 5, 'is_active' => 'No']]);
        $l->table('sessions')->insert([['id' => 1, 'name' => '2024-2025', 'is_active' => 'No'], ['id' => 2, 'name' => '2025-2026', 'is_active' => 'Yes']]);
        $l->table('terms')->insert([
            ['id' => 1, 'session_id' => 1, 'name' => '2024-2025-First Term', 'term_start' => null, 'term_end' => null],
            ['id' => 2, 'session_id' => 1, 'name' => '2023-2024-First Term', 'term_start' => '2024-09-09', 'term_end' => '2024-12-13'],
            ['id' => 3, 'session_id' => 2, 'name' => '2025-2026 First term', 'term_start' => '2025-09-08', 'term_end' => '2025-12-12'],
        ]);

        $l->table('users')->insert([
            ['id' => 1, 'email' => 'admin@x.com', 'name' => 'admin', 'phone' => '08011111111', 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 1],
            ['id' => 2, 'email' => 'pending@x.com', 'name' => 'pending', 'phone' => null, 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'Pending', 'user_role_id' => 1],
            ['id' => 3, 'email' => 'teacher@x.com', 'name' => 'Mr Teacher', 'phone' => '0803 222 3333', 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 3],
            ['id' => 10, 'email' => 'a@x.com', 'name' => 'mdls0001', 'phone' => '8100000000', 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 1],
            ['id' => 11, 'email' => 'b@x.com', 'name' => 'mdls0002', 'phone' => null, 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 2],
            ['id' => 12, 'email' => 'a@x.com', 'name' => 'mdls0003', 'phone' => null, 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 2],
            ['id' => 13, 'email' => 'orphan@x.com', 'name' => 'mdls0004', 'phone' => null, 'password' => $hash, 'is_active' => 'Yes', 'account_status' => 'active', 'user_role_id' => 2],
        ]);
        $l->table('staff_details')->insert([['user_id' => 3, 'gender' => 'Male', 'address' => 'Badagry', 'guarantor_details' => 'Mr G', 'date_joined' => '2024-01-01']]);
        $l->table('staff_classes')->insert([['user_id' => 3, 'class_id' => 1, 'is_active' => 'Yes', 'updated_date' => '2025-01-01 00:00:00']]);
        $l->table('student_details')->insert([
            ['id' => 5, 'user_id' => 10, 'firstname' => 'ADEBAYO', 'middlemane' => 'TOLU', 'lastname' => 'null', 'gender' => 'Unknow', 'dob' => null, 'class_id' => 1, 'religion' => 'Christian', 'address' => null, 'blood_group' => null],
            ['id' => 6, 'user_id' => 11, 'firstname' => 'Aisha', 'middlemane' => 'Bello', 'lastname' => 'Musa', 'gender' => 'Female', 'dob' => '2012-05-01', 'class_id' => 2, 'religion' => 'Islam', 'address' => null, 'blood_group' => null],
            ['id' => 7, 'user_id' => 12, 'firstname' => 'OLD', 'middlemane' => 'BOY', 'lastname' => 'null', 'gender' => 'Male', 'dob' => null, 'class_id' => 3, 'religion' => null, 'address' => null, 'blood_group' => null],
        ]);

        $l->table('exam_sheets')->insert([
            ['id' => 100, 'session_id' => 1, 'term_id' => 2, 'class_id' => 1, 'user_id' => 10, 'present_count' => '20', 'open_count' => '20', 'teacher_remark' => 'Good', 'director_comment' => null, 'total_score' => 0],
            ['id' => 101, 'session_id' => 2, 'term_id' => 3, 'class_id' => 1, 'user_id' => 10, 'present_count' => '58', 'open_count' => '62', 'teacher_remark' => null, 'director_comment' => 'Well done', 'total_score' => 0],
            ['id' => 102, 'session_id' => 2, 'term_id' => 3, 'class_id' => 2, 'user_id' => 10, 'present_count' => '20', 'open_count' => '20', 'teacher_remark' => null, 'director_comment' => null, 'total_score' => 0],
            ['id' => 103, 'session_id' => 2, 'term_id' => 3, 'class_id' => 2, 'user_id' => 11, 'present_count' => '20', 'open_count' => '20', 'teacher_remark' => null, 'director_comment' => null, 'total_score' => 0],
            ['id' => 104, 'session_id' => 2, 'term_id' => 3, 'class_id' => 1, 'user_id' => 13, 'present_count' => '20', 'open_count' => '20', 'teacher_remark' => null, 'director_comment' => null, 'total_score' => 0],
        ]);
        $l->table('exam_sheet_performances')->insert([
            ['exam_sheet_id' => 100, 'subject_id' => 1, 'ca_score' => 30, 'exam_score' => 40, 'total' => 70],
            ['exam_sheet_id' => 100, 'subject_id' => 2, 'ca_score' => 10, 'exam_score' => 10, 'total' => 20],
            ['exam_sheet_id' => 100, 'subject_id' => 3, 'ca_score' => 0, 'exam_score' => 0, 'total' => 0],
            ['exam_sheet_id' => 101, 'subject_id' => 1, 'ca_score' => 20, 'exam_score' => 30, 'total' => 50],
            ['exam_sheet_id' => 101, 'subject_id' => 3, 'ca_score' => 35, 'exam_score' => 45, 'total' => 80],
            ['exam_sheet_id' => 102, 'subject_id' => 1, 'ca_score' => 5, 'exam_score' => 5, 'total' => 10],
            ['exam_sheet_id' => 103, 'subject_id' => 1, 'ca_score' => 40, 'exam_score' => 60, 'total' => 100],
            ['exam_sheet_id' => 104, 'subject_id' => 1, 'ca_score' => 1, 'exam_score' => 1, 'total' => 2],
        ]);
    }

    public function test_roles_come_from_detail_rows_not_the_old_role_column(): void
    {
        $this->assertSame(3, Student::query()->count());
        $this->assertSame(Role::Student, User::query()->where('username', 'MSDL005')->first()->role);
        $this->assertSame(Role::Staff, User::query()->where('username', 'STF/0001')->first()->role);
        $this->assertSame(Role::Admin, User::query()->where('username', 'admin')->first()->role);
        $this->assertNull(User::query()->where('email', 'pending@x.com')->first());
        $this->assertNull(User::query()->where('email', 'orphan@x.com')->first());
    }

    public function test_old_passwords_still_work_and_nobody_is_forced_to_change_them(): void
    {
        $user = User::query()->where('username', 'MSDL006')->firstOrFail();

        $this->assertTrue(Hash::check('oldpass', $user->password));
        $this->assertFalse($user->must_change_password);
    }

    public function test_names_are_remapped_unknown_gender_stays_blank_and_duplicate_emails_are_dropped(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $this->assertSame('ADEBAYO', $tolu->last_name);
        $this->assertSame('TOLU', $tolu->first_name);
        $this->assertNull($tolu->gender);
        $this->assertSame('Christianity', $tolu->religion);
        $this->assertSame('ADEBAYO TOLU', $tolu->full_name);

        $aisha = Student::query()->where('admission_no', 'MSDL006')->firstOrFail();
        $this->assertSame(['Musa', 'Aisha', 'Bello', 'female'], [$aisha->last_name, $aisha->first_name, $aisha->middle_name, $aisha->gender]);

        $this->assertSame(1, User::query()->where('email', 'a@x.com')->count());
    }

    public function test_graduated_class_students_are_marked_graduated_without_a_current_enrollment(): void
    {
        $old = Student::query()->where('admission_no', 'MSDL007')->firstOrFail();

        $this->assertSame('graduated', $old->status);
        $this->assertSame(0, Enrollment::query()->where('student_id', $old->id)->count());
    }

    public function test_duplicate_terms_merge_into_the_one_with_sheets_and_each_session_gets_three_terms(): void
    {
        $this->assertSame(6, Term::query()->count());
        $first = Term::query()->whereHas('academicSession', fn ($q) => $q->where('name', '2024/2025'))->where('term', 1)->firstOrFail();

        $this->assertSame('2024-09-09', $first->starts_on->toDateString());
        $this->assertSame(1, Score::query()->where('term_id', $first->id)->where('student_id', Student::query()->where('admission_no', 'MSDL005')->value('id'))->count() ? 1 : 0);
    }

    public function test_scores_keep_ca_40_exam_60_totals_and_drop_blank_and_duplicate_subject_rows(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $first = Term::query()->whereHas('academicSession', fn ($q) => $q->where('name', '2024/2025'))->where('term', 1)->firstOrFail();

        $rows = Score::query()->where('student_id', $tolu->id)->where('term_id', $first->id)->get();

        $this->assertCount(1, $rows, 'merged duplicate Mathematics and the 0/0 CRS row are both dropped');
        $this->assertEquals(70, $rows[0]->total);
        $this->assertEquals(30, $rows[0]->ca1);
        $this->assertEquals(40, $rows[0]->exam);
        $this->assertSame(1, Subject::query()->where('name', 'Mathematics')->count());
        $this->assertSame('CRS', Subject::query()->where('code', 'CRS')->value('name'));
        $this->assertSame(0, Subject::query()->where('name', 'like', 'Test%')->count());
    }

    public function test_a_student_with_two_sheets_in_one_term_keeps_the_one_in_their_current_class(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $third = Term::query()->whereHas('academicSession', fn ($q) => $q->where('name', '2025/2026'))->where('term', 1)->firstOrFail();

        $result = TermResult::query()->where('student_id', $tolu->id)->where('term_id', $third->id)->firstOrFail();

        $this->assertSame('JSS 1', $result->term->classTerms()->where('school_class_id', $result->school_class_id)->first()->schoolClass->name);
        $this->assertSame(58, $result->times_present);
        $this->assertSame('Well done', $result->head_remark);
        $this->assertSame(1, $this->result['stats']['duplicate_sheets_resolved']);
    }

    public function test_the_default_attendance_of_20_is_imported_as_blank(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $first = Term::query()->whereHas('academicSession', fn ($q) => $q->where('name', '2024/2025'))->where('term', 1)->firstOrFail();

        $this->assertNull(TermResult::query()->where('student_id', $tolu->id)->where('term_id', $first->id)->value('times_present'));
    }

    public function test_sheets_without_a_student_record_are_reported_not_imported(): void
    {
        $this->assertSame(1, $this->result['stats']['sheets_without_student']);
        $this->assertTrue(collect($this->result['report'])->contains(fn (string $line): bool => str_contains($line, '1 exam sheets belong to 1 accounts')));
    }

    public function test_class_history_and_outcomes_follow_the_sessions(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $history = Enrollment::query()->where('student_id', $tolu->id)->with(['academicSession', 'schoolClass'])->get()->sortBy(fn ($e) => $e->academicSession->name)->values();

        $this->assertSame(['2024/2025', '2025/2026'], $history->pluck('academicSession.name')->all());
        $this->assertSame(['JSS 1', 'JSS 1'], $history->pluck('schoolClass.name')->all());
        $this->assertSame('repeated', $history[0]->outcome);
        $this->assertNull($history[1]->outcome);
    }

    public function test_results_are_compiled_and_the_active_term_and_class_teacher_are_set(): void
    {
        $tolu = Student::query()->where('admission_no', 'MSDL005')->firstOrFail();
        $third = Term::query()->whereHas('academicSession', fn ($q) => $q->where('name', '2025/2026'))->where('term', 1)->firstOrFail();

        $result = TermResult::query()->where('student_id', $tolu->id)->where('term_id', $third->id)->firstOrFail();
        $this->assertEquals(130, $result->total);
        $this->assertEquals(65, $result->average);
        $this->assertSame(2, $result->subjects_counted);

        $this->assertSame($third->id, config('school.active_term_id'));
        $this->assertSame(User::query()->where('username', 'STF/0001')->value('id'), SchoolClass::query()->where('name', 'JSS 1')->value('class_teacher_id'));
    }

    public function test_running_it_twice_gives_the_same_result(): void
    {
        $again = app(LegacyImporter::class)->run(storage_path('app/nonexistent'));

        $this->assertSame($this->result['stats'], $again['stats']);
        $this->assertSame(3, Student::query()->count());
        $this->assertSame(Score::query()->count(), $again['stats']['scores']);
    }

    public function test_the_report_file_is_written(): void
    {
        app(LegacyImporter::class)->saveReport();

        Storage::disk('local')->assertExists('legacy-import-report.txt');
    }
}
