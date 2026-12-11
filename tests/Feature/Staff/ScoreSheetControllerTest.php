<?php

namespace Tests\Feature\Staff;

use App\Enums\Role;
use App\Models\AssessmentScheme;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\CurrentTerm;
use Database\Factories\AssessmentSchemeFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\SimpleExcel\SimpleExcelReader;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ScoreSheetControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private User $teacher;

    private ClassSubject $classSubject;

    private SchoolClass $class;

    /** @var Collection<int, Student> */
    private $students;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [100, 60]]);
        $this->activateTerm();
        $this->teacher = User::factory()->staff()->create();
        $this->class = SchoolClass::factory()->create();
        $this->classSubject = ClassSubject::query()->create([
            'school_class_id' => $this->class->id, 'subject_id' => Subject::factory()->create()->id, 'teacher_id' => $this->teacher->id,
        ]);
        $this->students = Student::factory()->count(3)->create()->each(fn (Student $student) => Enrollment::factory()->create([
            'student_id' => $student->id, 'academic_session_id' => config('school.active_session_id'), 'school_class_id' => $this->class->id,
        ]));
    }

    public function test_my_subjects_lists_only_my_subjects_with_progress(): void
    {
        $other = ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => Subject::factory()->create(['name' => 'Not Mine'])->id]);
        Score::factory()->create(['term_id' => config('school.active_term_id'), 'student_id' => $this->students[0]->id, 'subject_id' => $this->classSubject->subject_id, 'school_class_id' => $this->class->id]);

        $this->actingAs($this->teacher)->get(route('staff.subjects.index'))
            ->assertOk()->assertSee($this->classSubject->subject->name)->assertSee('1/3')->assertDontSee('Not Mine');

        $this->actingAs($this->teacher)->get(route('staff.subjects.index', ['all' => 1]))->assertDontSee('Not Mine');
        $this->actingAs($this->admin())->get(route('staff.subjects.index', ['all' => 1]))->assertSee('Not Mine');
    }

    public function test_sheet_shows_columns_from_the_class_formula_and_its_students(): void
    {
        $this->actingAs($this->teacher)->get(route('staff.scores.edit', $this->classSubject))
            ->assertOk()->assertSee('1st CA /20')->assertSee('Exam /100')->assertSee($this->students[0]->full_name);
    }

    #[TestWith([Role::Admin])]
    #[TestWith([Role::Director])]
    public function test_administrators_can_find_and_save_scores_for_an_unassigned_subject(Role $role): void
    {
        $actor = User::factory()->role($role)->create();
        $this->classSubject->update(['teacher_id' => null]);
        $sheetUrl = route('staff.scores.edit', $this->classSubject);
        $student = $this->students[0];

        $this->actingAs($actor)->get(route('staff.subjects.index'))
            ->assertOk()->assertSee('Score entry')->assertSeeHtml('href="'.$sheetUrl.'"');
        $this->get($sheetUrl)->assertOk()
            ->assertSeeHtml('href="'.route('staff.subjects.index', ['class' => $this->class->id]).'"')
            ->assertSee('Save all');
        $this->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $student->id => ['ca1' => '15'],
        ]])->assertRedirect($sheetUrl)->assertSessionHas('status', 'Scores saved (1 student).');

        $this->assertDatabaseHas('scores', [
            'term_id' => config('school.active_term_id'),
            'school_class_id' => $this->class->id,
            'subject_id' => $this->classSubject->subject_id,
            'student_id' => $student->id,
            'entered_by' => $actor->id,
            'ca1' => 15,
        ]);
    }

    public function test_administrators_can_filter_score_sheets_by_class(): void
    {
        $otherClass = SchoolClass::factory()->create();
        $otherSubject = ClassSubject::query()->create(['school_class_id' => $otherClass->id, 'subject_id' => Subject::factory()->create()->id]);

        $this->actingAs($this->admin())->get(route('staff.subjects.index', ['class' => $otherClass->id]))
            ->assertOk()
            ->assertSeeHtml('href="'.route('staff.scores.edit', $otherSubject).'"')
            ->assertDontSeeHtml('href="'.route('staff.scores.edit', $this->classSubject).'"');
    }

    public function test_saving_stores_raw_values_abs_and_the_weighted_total(): void
    {
        [$a, $b, $c] = $this->students;

        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $a->id => ['ca1' => '15', 'ca2' => '14', 'exam' => '72'],
            $b->id => ['ca1' => '12', 'ca2' => '14', 'exam' => 'a'],
            $c->id => ['ca1' => '', 'ca2' => '', 'exam' => ''],
        ]])->assertRedirect(route('staff.scores.edit', $this->classSubject))->assertSessionHas('status', 'Scores saved (2 students).');

        $first = Score::query()->where('student_id', $a->id)->firstOrFail();
        $this->assertSame(72.2, $first->total);
        $this->assertSame(72.0, $first->exam);
        $this->assertSame($this->teacher->id, $first->entered_by);

        $absent = Score::query()->where('student_id', $b->id)->firstOrFail();
        $this->assertSame(['exam'], $absent->absent);
        $this->assertNull($absent->exam);
        $this->assertSame(26.0, $absent->total);

        $this->assertDatabaseMissing('scores', ['student_id' => $c->id]);
    }

    public function test_one_bad_value_saves_nothing_and_keeps_what_was_typed(): void
    {
        [$a, $b] = $this->students;

        $this->actingAs($this->teacher)->from(route('staff.scores.edit', $this->classSubject))
            ->put(route('staff.scores.update', $this->classSubject), ['rows' => [
                $a->id => ['ca1' => '15', 'ca2' => '14', 'exam' => '72'],
                $b->id => ['ca1' => '25', 'ca2' => 'x', 'exam' => ''],
            ]])
            ->assertRedirect(route('staff.scores.edit', $this->classSubject))
            ->assertSessionHasErrors(["rows.{$b->id}.ca1" => 'Must be between 0 and 20.', "rows.{$b->id}.ca2" => 'Enter a number or ABS.']);

        $this->assertSame(0, Score::query()->count());
    }

    public function test_clearing_every_box_removes_the_score_and_resaving_updates_in_place(): void
    {
        $a = $this->students[0];
        $save = fn (array $row) => $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [$a->id => $row]]);

        $save(['ca1' => '10', 'ca2' => '10', 'exam' => '50']);
        $save(['ca1' => '20', 'ca2' => '10', 'exam' => '50']);
        $this->assertSame(1, Score::query()->count());
        $this->assertSame(20.0, Score::query()->first()->ca1);

        $save(['ca1' => '', 'ca2' => '', 'exam' => '']);
        $this->assertSame(0, Score::query()->count());
    }

    public function test_saving_takes_over_a_score_left_under_the_students_previous_class(): void
    {
        [$a, $b] = $this->students;
        $previousClass = SchoolClass::factory()->create();
        $leftBehind = fn (Student $student) => Score::factory()->create([
            'term_id' => config('school.active_term_id'), 'student_id' => $student->id,
            'subject_id' => $this->classSubject->subject_id, 'school_class_id' => $previousClass->id,
        ]);
        $moved = $leftBehind($a);
        $kept = $leftBehind($b);

        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $a->id => ['ca1' => '15', 'ca2' => '14', 'exam' => '72'],
            $b->id => ['ca1' => '', 'ca2' => '', 'exam' => ''],
        ]])->assertRedirect(route('staff.scores.edit', $this->classSubject))->assertSessionHas('status', 'Scores saved (1 student).');

        $this->assertSame(2, Score::query()->count());
        $this->assertDatabaseHas('scores', ['id' => $moved->id, 'school_class_id' => $this->class->id, 'ca1' => 15]);
        $this->assertDatabaseHas('scores', ['id' => $kept->id, 'school_class_id' => $previousClass->id]);
    }

    public function test_only_registered_students_appear_on_an_elective_sheet(): void
    {
        $this->classSubject->update(['is_elective' => true]);
        $this->students[0]->electives()->attach($this->classSubject->subject_id, ['academic_session_id' => config('school.active_session_id')]);

        $this->actingAs($this->teacher)->get(route('staff.scores.edit', $this->classSubject))
            ->assertSee($this->students[0]->full_name)->assertDontSee($this->students[1]->full_name);

        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $this->students[1]->id => ['ca1' => '10'],
        ]]);
        $this->assertSame(0, Score::query()->count());
    }

    public function test_a_teacher_cannot_open_or_save_a_subject_they_do_not_teach(): void
    {
        $stranger = User::factory()->staff()->create();

        $this->actingAs($stranger)->get(route('staff.scores.edit', $this->classSubject))->assertForbidden();
        $this->actingAs($stranger)->put(route('staff.scores.update', $this->classSubject), ['rows' => []])->assertForbidden();
        $this->actingAs($stranger)->get(route('staff.scores.export', $this->classSubject))->assertForbidden();
        $this->actingAs($this->admin())->get(route('staff.scores.edit', $this->classSubject))->assertOk();
    }

    public function test_locked_class_cannot_be_saved_but_can_be_viewed(): void
    {
        $this->actingAs($this->admin())->put(route('admin.classes.lock', $this->class))->assertSessionHas('status', "{$this->class->name} scores are now locked.");

        $this->actingAs($this->teacher)->get(route('staff.scores.edit', $this->classSubject))->assertOk()->assertSee('are locked');
        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [$this->students[0]->id => ['ca1' => '10']]])
            ->assertSessionHas('error');
        $this->assertSame(0, Score::query()->count());

        $this->actingAs($this->admin())->put(route('admin.classes.lock', $this->class))->assertSessionHas('status', "{$this->class->name} scores are unlocked.");
        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [$this->students[0]->id => ['ca1' => '10']]]);
        $this->assertSame(1, Score::query()->count());
    }

    public function test_totals_use_the_terms_formula_copy_not_the_current_formula(): void
    {
        app(CurrentTerm::class)->classTermFor($this->class);
        $scheme = AssessmentScheme::default();
        $scheme->update(['components' => AssessmentSchemeFactory::components(['ca1' => [50, 50], 'exam' => [50, 50]])]);

        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $this->students[0]->id => ['ca1' => '20', 'ca2' => '20', 'exam' => '100'],
        ]]);

        $this->assertSame(100.0, Score::query()->first()->total);
    }

    public function test_excel_export_lists_students_and_the_formula_columns(): void
    {
        $this->actingAs($this->teacher)->put(route('staff.scores.update', $this->classSubject), ['rows' => [
            $this->students[0]->id => ['ca1' => '15', 'ca2' => 'abs', 'exam' => '70'],
        ]]);

        $response = $this->actingAs($this->teacher)->get(route('staff.scores.export', $this->classSubject))->assertOk();
        $rows = SimpleExcelReader::create($response->baseResponse->getFile()->getPathname(), 'xlsx')->noHeaderRow()->getRows()->all();

        $this->assertSame(['Admission no', 'Name', '1st CA /20', '2nd CA /20', 'Exam /100'], $rows[0]);
        $this->assertCount(4, $rows);
        $row = collect($rows)->firstWhere(0, $this->students[0]->admission_no);
        $this->assertSame([15, 'ABS', 70], [$row[2], $row[3], $row[4]]);
    }

    public function test_excel_import_saves_matching_rows_and_is_all_or_nothing(): void
    {
        $path = sys_get_temp_dir().'/scores-'.uniqid().'.xlsx';
        $writer = SimpleExcelWriter::create($path)->noHeaderRow();
        $writer->addRow(['Admission no', 'Name', '1st CA /20', '2nd CA /20', 'Exam /100']);
        $writer->addRow([$this->students[0]->admission_no, 'x', 18, 'ABS', 60]);
        $writer->addRow(['UNKNOWN/1', 'x', 1, 1, 1]);
        $writer->close();

        $this->actingAs($this->teacher)->post(route('staff.scores.import', $this->classSubject), ['file' => new UploadedFile($path, 'scores.xlsx', null, null, true)])
            ->assertSessionHas('status', 'Imported scores for 1 students.');
        $score = Score::query()->firstOrFail();
        $this->assertSame(['ca2'], $score->absent);
        $this->assertSame(54.0, $score->total);

        $bad = sys_get_temp_dir().'/bad-'.uniqid().'.xlsx';
        $writer = SimpleExcelWriter::create($bad)->noHeaderRow();
        $writer->addRow(['Admission no', 'Name', 'a', 'b', 'c']);
        $writer->addRow([$this->students[1]->admission_no, 'x', 5, 5, 500]);
        $writer->close();

        $this->actingAs($this->teacher)->post(route('staff.scores.import', $this->classSubject), ['file' => new UploadedFile($bad, 'bad.xlsx', null, null, true)])
            ->assertSessionHas('error');
        $this->assertSame(1, Score::query()->count());
    }
}
