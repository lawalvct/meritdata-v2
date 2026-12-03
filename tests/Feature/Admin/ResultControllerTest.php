<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\CommentBank;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\CurrentTerm;
use App\Services\ScoreSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ResultControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private SchoolClass $class;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme();
        $this->term = $this->activateTerm();
        $this->class = SchoolClass::factory()->create(['name' => 'JSS 2']);
        app(CurrentTerm::class)->classTermFor($this->class);

        $teacher = User::factory()->staff()->create();
        $maths = ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => Subject::factory()->create(['name' => 'Mathematics', 'code' => 'MTH'])->id, 'teacher_id' => $teacher->id, 'sort_order' => 1]);
        ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => Subject::factory()->create(['name' => 'English Language', 'code' => 'ENG'])->id, 'sort_order' => 2]);

        $rows = [];
        foreach ([['Zed', 'Adamu', 18, 15, 50], ['Amy', 'Bello', 10, 10, 30]] as [$first, $last, $a, $b, $c]) {
            $student = Student::factory()->create(['first_name' => $first, 'last_name' => $last]);
            Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $this->term->academic_session_id, 'school_class_id' => $this->class->id]);
            $rows[$student->id] = ['ca1' => (string) $a, 'ca2' => (string) $b, 'exam' => (string) $c];
        }
        app(ScoreSheet::class)->save($maths, ClassTerm::query()->where('school_class_id', $this->class->id)->first()->load('term'), $rows, $teacher);
    }

    public function test_results_grid_shows_progress_per_class_for_the_active_term_by_default(): void
    {
        $this->actingAs($this->admin())->get(route('admin.results.index'))
            ->assertOk()->assertSee('JSS 2')->assertSee('2/4')->assertSee('50%')->assertSee('Visible')->assertSee('Open')
            ->assertSeeHtml('href="'.route('staff.subjects.index', ['class' => $this->class->id]).'"');
    }

    public function test_older_terms_open_through_the_picker_url(): void
    {
        $other = $this->academicSession('2025/2026')->terms()->where('term', 1)->first();
        ClassTerm::query()->create(['term_id' => $other->id, 'school_class_id' => $this->class->id, 'scheme' => []]);

        $this->actingAs($this->admin())->get(route('admin.results.index', $other))
            ->assertOk()->assertSee('2025/2026 · 1st Term')
            ->assertDontSeeHtml('href="'.route('staff.subjects.index', ['class' => $this->class->id]).'"');
    }

    public function test_whole_term_and_per_class_visibility_switches_toggle(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.results.term-visibility', $this->term))->assertSessionHas('status');
        $this->assertFalse($this->term->fresh()->results_visible);
        $this->actingAs($admin)->put(route('admin.results.term-visibility', $this->term));
        $this->assertTrue($this->term->fresh()->results_visible);

        $this->actingAs($admin)->put(route('admin.results.class-visibility', [$this->term, $this->class]))->assertSessionHas('status', 'JSS 2 results are hidden from students and parents.');
        $this->assertFalse(ClassTerm::query()->where('school_class_id', $this->class->id)->first()->results_visible);
    }

    public function test_lock_and_recalculate(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.results.lock', [$this->term, $this->class]));
        $this->assertTrue(ClassTerm::query()->where('school_class_id', $this->class->id)->first()->scores_locked);

        TermResult::query()->update(['average' => 0, 'position' => null]);
        $this->actingAs($admin)->post(route('admin.results.recalculate', [$this->term, $this->class]))->assertSessionHas('status', 'JSS 2 results recalculated.');
        $this->assertSame([1, 2], TermResult::query()->orderBy('position')->pluck('position')->all());
    }

    public function test_staff_cannot_use_the_results_screens(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.results.index'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.results.term-visibility', $this->term))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.results.broadsheet', [$this->term, $this->class]))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.results.broadsheet.pdf', [$this->term, $this->class]))->assertForbidden();
    }

    public function test_broadsheet_ranks_students_and_exports_to_excel(): void
    {
        $this->actingAs($this->admin())->get(route('admin.results.broadsheet', [$this->term, $this->class]))
            ->assertOk()->assertSeeInOrder(['Adamu Zed', 'Bello Amy'])->assertSeeText(['Mathematics', 'English Language', 'Download PDF', 'Provisional']);

        $response = $this->actingAs($this->admin())->get(route('admin.results.broadsheet.export', [$this->term, $this->class]))->assertOk();
        $rows = SimpleExcelReader::create($response->baseResponse->getFile()->getPathname(), 'xlsx')->noHeaderRow()->getRows()->all();

        $this->assertSame(['Pos', 'Admission no', 'Name'], array_slice($rows[0], 0, 3));
        $this->assertSame(['MTH', 'ENG'], array_slice($rows[0], 3, 2));
        $this->assertSame(1, $rows[1][0]);
        $this->assertCount(3, $rows);
    }

    public function test_broadsheet_download_is_an_a4_landscape_pdf(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.results.broadsheet.pdf', [$this->term, $this->class]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('jss-2-1st-term-broadsheet.pdf');

        $this->assertStringContainsString('/MediaBox [0.000 0.000 841.890 595.280]', $response->getContent());
    }

    public function test_head_remarks_are_prefilled_from_the_comment_bank_and_saved(): void
    {
        CommentBank::query()->create(['min_avg' => 0, 'max_avg' => 100, 'teacher_comment' => 'T', 'head_comment' => 'Suggested head remark']);

        $this->actingAs($this->admin())->get(route('admin.results.head-remarks.edit', [$this->term, $this->class]))->assertOk()->assertSee('Suggested head remark');

        $result = TermResult::query()->orderBy('position')->first();
        $this->actingAs($this->admin())->put(route('admin.results.head-remarks.update', [$this->term, $this->class]), ['rows' => [$result->student_id => ' Well done ']])
            ->assertSessionHas('status', 'Head remarks saved.');

        $this->assertSame('Well done', $result->fresh()->head_remark);
    }

    public function test_class_teacher_sees_suggested_remark_pre_filled(): void
    {
        CommentBank::query()->create(['min_avg' => 0, 'max_avg' => 100, 'teacher_comment' => 'Suggested teacher remark', 'head_comment' => 'H']);
        $teacher = User::factory()->staff()->create();
        $this->class->update(['class_teacher_id' => $teacher->id]);

        $this->actingAs($teacher)->get(route('staff.my-class.edit'))->assertSee('Suggested teacher remark');
    }
}
