<?php

namespace Tests\Feature\Portal;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\CurrentTerm;
use App\Services\ScoreSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private Term $term;

    private SchoolClass $class;

    private ClassSubject $classSubject;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme();
        Grade::query()->create(['min_score' => 0, 'max_score' => 100, 'grade' => 'A', 'remark' => 'Ok']);
        $this->term = $this->activateTerm();
        $this->class = SchoolClass::factory()->create(['name' => 'JSS 1']);
        app(CurrentTerm::class)->classTermFor($this->class);
        $this->teacher = User::factory()->staff()->create();
        $this->classSubject = ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => Subject::factory()->create()->id]);
    }

    private function enrol(Student $student): Student
    {
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $this->term->academic_session_id, 'school_class_id' => $this->class->id]);
        app(ScoreSheet::class)->save($this->classSubject, ClassTerm::query()->where('term_id', $this->term->id)->first()->load('term'), [$student->id => ['ca1' => '15', 'ca2' => '15', 'exam' => '40']], $this->teacher);

        return $student;
    }

    public function test_student_home_shows_their_class_and_latest_result_with_view_and_pdf_links(): void
    {
        $student = $this->enrol(Student::factory()->create(['first_name' => 'Tolu', 'last_name' => 'Adebayo']));

        $this->actingAs($student->user)->get(route('portal.dashboard'))
            ->assertOk()->assertSee('Adebayo Tolu')->assertSee('JSS 1')->assertSee('Latest result')
            ->assertSee('1st Term · 2026/2027')->assertSee('Average 70.0%')->assertSee('Position 1 of 1')->assertSee('PDF');
    }

    public function test_student_without_results_sees_a_friendly_message(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)->get(route('portal.dashboard'))->assertOk()->assertSee('No results yet');
    }

    public function test_hidden_results_are_not_linked_and_say_so(): void
    {
        $student = $this->enrol(Student::factory()->create());
        $this->term->update(['results_visible' => false]);

        $this->actingAs($student->user)->get(route('portal.results.index'))
            ->assertOk()->assertSee('Results for this term are not available yet.')->assertDontSee('Average 70.0%')->assertDontSee('>PDF<', false);
    }

    public function test_student_results_list_shows_every_visible_term_newest_first(): void
    {
        $student = $this->enrol(Student::factory()->create());
        $second = $this->term->academicSession->terms()->where('term', 2)->first();
        app(CurrentTerm::class)->activate($second);
        app(ScoreSheet::class)->save($this->classSubject, ClassTerm::query()->where('term_id', $second->id)->first()->load('term'), [$student->id => ['ca1' => '20', 'ca2' => '20', 'exam' => '60']], $this->teacher);

        $this->actingAs($student->user)->get(route('portal.results.index'))
            ->assertOk()->assertSeeInOrder(['2nd Term · 2026/2027', '1st Term · 2026/2027']);
    }

    public function test_parent_home_has_a_card_per_child_and_results_list_can_focus_one(): void
    {
        $parent = User::factory()->parent()->create();
        $guardian = Guardian::factory()->create(['user_id' => $parent->id, 'phone' => $parent->phone]);
        $one = $this->enrol(Student::factory()->create(['first_name' => 'Amaka', 'last_name' => 'Eze']));
        $two = $this->enrol(Student::factory()->create(['first_name' => 'Bayo', 'last_name' => 'Eze']));
        $stranger = $this->enrol(Student::factory()->create(['first_name' => 'Stranger', 'last_name' => 'Other']));
        $guardian->students()->attach([$one->id, $two->id]);

        $this->actingAs($parent)->get(route('portal.dashboard'))
            ->assertOk()->assertSee('Eze Amaka')->assertSee('Eze Bayo')->assertDontSee('Other Stranger');

        $this->actingAs($parent)->get(route('portal.results.index', ['child' => $one->id]))
            ->assertOk()->assertSee('Eze Amaka')->assertDontSee('Eze Bayo');

        $this->actingAs($parent)->get(route('portal.results.index', ['child' => $stranger->id]))
            ->assertOk()->assertDontSee('Other Stranger')->assertSee('Eze Amaka')->assertSee('Eze Bayo');
    }

    public function test_staff_and_admins_cannot_open_the_portal(): void
    {
        $this->actingAs($this->teacher)->get(route('portal.results.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('portal.dashboard'))->assertForbidden();
    }

    public function test_portal_nav_for_students_and_parents_now_includes_results(): void
    {
        $this->actingAs(Student::factory()->create()->user)->get(route('portal.dashboard'))->assertSee(route('portal.results.index'), false);
    }
}
