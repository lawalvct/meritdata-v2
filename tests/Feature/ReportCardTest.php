<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\CurrentTerm;
use App\Services\ResultCompiler;
use App\Services\ScoreSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ReportCardTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private Term $term;

    private SchoolClass $class;

    private Student $student;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [100, 60]]);
        foreach ([[90, 100, 'AA', 'Distinction'], [75, 89.99, 'A', 'Excellent'], [0, 74.99, 'F', 'Fail']] as [$min, $max, $grade, $remark]) {
            Grade::query()->create(['min_score' => $min, 'max_score' => $max, 'grade' => $grade, 'remark' => $remark]);
        }

        $this->term = $this->activateTerm();
        $this->teacher = User::factory()->staff()->create(['name' => 'Tunde Bakare']);
        $section = Section::factory()->create(['report_school_name' => 'TEST COLLEGE', 'head_title' => 'Principal', 'head_name' => 'Dr Head']);
        $this->class = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'class_teacher_id' => $this->teacher->id]);
        app(CurrentTerm::class)->classTermFor($this->class);

        $subject = Subject::factory()->create(['name' => 'Mathematics']);
        $classSubject = ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id]);
        $this->student = Student::factory()->create(['first_name' => 'Tolu', 'last_name' => 'Adebayo']);
        Enrollment::factory()->create(['student_id' => $this->student->id, 'academic_session_id' => $this->term->academic_session_id, 'school_class_id' => $this->class->id]);

        $classTerm = ClassTerm::query()->where('term_id', $this->term->id)->firstOrFail();
        app(ScoreSheet::class)->save($classSubject, $classTerm->load('term'), [$this->student->id => ['ca1' => '15', 'ca2' => 'abs', 'exam' => '72']], $this->teacher);
    }

    private function termResult(): TermResult
    {
        return TermResult::query()->where('student_id', $this->student->id)->firstOrFail();
    }

    public function test_saving_scores_compiles_the_class_automatically(): void
    {
        $result = $this->termResult();
        $this->assertSame(1, $result->subjects_counted);
        $this->assertEquals(58.2, $result->total);
        $this->assertSame(1, $result->position);
    }

    public function test_card_shows_everything_from_stored_data(): void
    {
        $this->actingAs($this->admin())->get(route('report-cards.show', $this->termResult()))
            ->assertOk()
            ->assertSee('TEST COLLEGE')
            ->assertSee('1ST TERM REPORT', false)->assertSee('2026/2027')
            ->assertSee('Adebayo Tolu')->assertSee('JSS 1')
            ->assertSee('Mathematics')->assertSee('ABS')
            ->assertSee('58.2')->assertSee('Fail')
            ->assertSee('Tunde Bakare')->assertSee('Dr Head')
            ->assertSee('Download PDF');
    }

    public function test_third_term_card_adds_cumulative_columns_and_a_status(): void
    {
        $third = $this->term->academicSession->terms()->where('term', 3)->first();
        app(CurrentTerm::class)->activate($third);
        $classSubject = ClassSubject::query()->first();
        $classTerm = ClassTerm::query()->where('term_id', $third->id)->where('school_class_id', $this->class->id)->firstOrFail();
        app(ScoreSheet::class)->save($classSubject, $classTerm->load('term'), [$this->student->id => ['ca1' => '20', 'ca2' => '20', 'exam' => '100']], $this->teacher);

        $result = TermResult::query()->where('term_id', $third->id)->firstOrFail();

        $this->actingAs($this->admin())->get(route('report-cards.show', $result))
            ->assertOk()->assertSee('3RD TERM REPORT', false)->assertSee('Cumu-', false)->assertSee('Cumulative avg.')->assertSee('Graduating');
    }

    public function test_card_is_marked_provisional_while_scores_are_missing(): void
    {
        $subject = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => $subject->id]);
        app(ResultCompiler::class)->compile(ClassTerm::query()->where('term_id', $this->term->id)->first());

        $this->actingAs($this->admin())->get(route('report-cards.show', $this->termResult()))->assertSee('Provisional: some scores are still being entered');
    }

    public function test_signatures_and_stamp_are_embedded_from_private_storage(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.settings.sections.signature.update', $this->class->section), ['signature' => UploadedFile::fake()->image('h.png', 300, 100)]);
        $this->actingAs($admin)->put(route('admin.settings.branding.update'), ['stamp' => UploadedFile::fake()->image('s.png', 200, 200)]);
        $teacher = $this->teacher->staff()->create(['staff_no' => 'STF/9', 'gender' => 'male']);
        $this->actingAs($admin)->put(route('admin.staff.signature.update', $teacher), ['signature' => UploadedFile::fake()->image('t.png', 300, 100)]);

        $html = $this->actingAs($admin)->get(route('report-cards.show', $this->termResult()))->getContent();

        $this->assertSame(4, substr_count($html, 'src="data:image/png;base64,'), 'logo, head, teacher and stamp images');
    }

    public function test_pdf_downloads_for_one_student_and_for_a_whole_class(): void
    {
        $admin = $this->admin();

        $one = $this->actingAs($admin)->get(route('report-cards.pdf', $this->termResult()))->assertOk();
        $this->assertStringStartsWith('%PDF', $one->getContent());

        $all = $this->actingAs($admin)->get(route('report-cards.class', [$this->term, $this->class]))->assertOk();
        $this->assertStringStartsWith('%PDF', $all->getContent());
        $this->assertStringContainsString('jss-1-1st-term-20262027.pdf', $all->headers->get('content-disposition'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_large_class_download_includes_every_third_term_report_within_128_mb(): void
    {
        ini_set('memory_limit', '128M');

        $term = $this->term->academicSession->terms()->where('term', 3)->firstOrFail();
        app(CurrentTerm::class)->classTermFor($this->class, $term);
        $subjects = Subject::factory()->count(18)->create();
        $scoreSubjects = $subjects->map(fn (Subject $subject): array => ['subject_id' => $subject->id])->all();
        $students = Student::factory()->count(41)->create();

        foreach ($subjects as $subject) {
            ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => $subject->id]);
        }

        foreach ($students as $student) {
            TermResult::query()->create([
                'student_id' => $student->id,
                'term_id' => $term->id,
                'school_class_id' => $this->class->id,
                'subjects_counted' => $subjects->count(),
                'average' => 50,
                'total' => 900,
            ]);
            Score::factory()->count($subjects->count())->sequence(...$scoreSubjects)
                ->create(['student_id' => $student->id, 'term_id' => $term->id, 'school_class_id' => $this->class->id]);
        }

        $response = $this->actingAs($this->admin())->get(route('report-cards.class', [$term, $this->class]))
            ->assertOk()->assertDownload('jss-1-3rd-term-20262027.pdf');

        $this->assertSame(41, preg_match_all('~/Type /Page\b~', $response->getContent()));
    }

    public function test_class_pdf_is_for_admins_and_that_classs_teacher_only(): void
    {
        $this->actingAs($this->teacher)->get(route('report-cards.class', [$this->term, $this->class]))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('report-cards.class', [$this->term, $this->class]))->assertForbidden();
        $this->actingAs($this->student->user)->get(route('report-cards.class', [$this->term, $this->class]))->assertForbidden();
    }

    public function test_staff_see_only_the_class_they_teach(): void
    {
        $this->actingAs($this->teacher)->get(route('report-cards.show', $this->termResult()))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('report-cards.show', $this->termResult()))->assertForbidden();
    }

    public function test_student_sees_only_their_own_card_when_visible(): void
    {
        $this->actingAs($this->student->user)->get(route('report-cards.show', $this->termResult()))->assertOk();
        $this->actingAs($this->student->user)->get(route('report-cards.pdf', $this->termResult()))->assertOk();

        $other = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $other->id, 'academic_session_id' => $this->term->academic_session_id, 'school_class_id' => $this->class->id]);
        app(ResultCompiler::class)->compile(ClassTerm::query()->where('term_id', $this->term->id)->first());
        $theirs = TermResult::query()->where('student_id', $other->id)->firstOrFail();

        $this->actingAs($this->student->user)->get(route('report-cards.show', $theirs))->assertNotFound();
    }

    public function test_parent_sees_only_their_linked_children(): void
    {
        $parent = User::factory()->parent()->create();
        $guardian = Guardian::factory()->create(['user_id' => $parent->id, 'phone' => $parent->phone]);
        $other = User::factory()->parent()->create();
        Guardian::factory()->create(['user_id' => $other->id, 'phone' => $other->phone]);
        $this->student->guardians()->attach($guardian->id);

        $this->actingAs($parent)->get(route('report-cards.show', $this->termResult()))->assertOk();
        $this->actingAs($other)->get(route('report-cards.show', $this->termResult()))->assertNotFound();
    }

    public function test_results_are_visible_by_default_and_hidden_by_the_term_or_class_switch(): void
    {
        $student = $this->student->user;
        $this->actingAs($student)->get(route('report-cards.show', $this->termResult()))->assertOk();

        $this->term->update(['results_visible' => false]);
        $this->actingAs($student)->get(route('report-cards.show', $this->termResult()))->assertForbidden()->assertSee('Results for this term are not available yet.');
        $this->actingAs($this->teacher)->get(route('report-cards.show', $this->termResult()))->assertOk();
        $this->actingAs($this->admin())->get(route('report-cards.show', $this->termResult()))->assertOk();

        $this->term->update(['results_visible' => true]);
        ClassTerm::query()->where('term_id', $this->term->id)->update(['results_visible' => false]);
        $this->actingAs($student)->get(route('report-cards.show', $this->termResult()))->assertForbidden();

        ClassTerm::query()->where('term_id', $this->term->id)->update(['results_visible' => true]);
        $this->actingAs($student)->get(route('report-cards.show', $this->termResult()))->assertOk();
    }

    public function test_guests_cannot_open_a_report_card(): void
    {
        $this->get(route('report-cards.show', $this->termResult()))->assertRedirect(route('login'));
    }

    public function test_position_can_be_hidden_with_the_setting(): void
    {
        $this->markTestSkipped('Position is commented out of reports/_card.blade.php for now.');

        $this->actingAs($this->admin())->get(route('report-cards.show', $this->termResult()))->assertSee('1 of 1');

        Setting::put(['show_position' => false]);
        $this->actingAs($this->admin())->get(route('report-cards.show', $this->termResult()))->assertDontSee('1 of 1');
    }
}
