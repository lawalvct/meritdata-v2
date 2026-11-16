<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\PromotionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private AcademicSession $old;

    private AcademicSession $new;

    private SchoolClass $jss1;

    private SchoolClass $jss2;

    private SchoolClass $sss3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme();
        $this->old = $this->academicSession('2026/2027');
        $this->new = $this->academicSession('2027/2028');
        $this->activateTerm(3, $this->old);

        $this->jss2 = SchoolClass::factory()->create(['name' => 'JSS 2', 'level' => 2]);
        $this->jss1 = SchoolClass::factory()->create(['name' => 'JSS 1', 'level' => 1, 'next_class_id' => $this->jss2->id]);
        $this->sss3 = SchoolClass::factory()->create(['name' => 'SS 3', 'level' => 9]);
    }

    private function enrol(SchoolClass $class, ?float $cumulative = null, array $attributes = []): Student
    {
        $student = Student::factory()->create($attributes);
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $this->old->id, 'school_class_id' => $class->id]);

        if ($cumulative !== null) {
            TermResult::query()->create([
                'term_id' => $this->old->terms()->where('term', 3)->value('id'), 'student_id' => $student->id, 'school_class_id' => $class->id,
                'subjects_counted' => 5, 'average' => $cumulative, 'cumulative_average' => $cumulative,
            ]);
        }

        return $student;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $decisions, array $extra = []): array
    {
        return ['target_id' => $this->new->id, 'decisions' => $decisions, ...$extra];
    }

    public function test_suggestions_follow_the_pass_mark_and_the_classs_next_class(): void
    {
        $service = app(PromotionService::class);
        $pass = $this->enrol($this->jss1, 55);
        $fail = $this->enrol($this->jss1, 30);
        $last = $this->enrol($this->sss3, 80);
        $none = $this->enrol($this->jss1);

        $suggestions = $service->candidates($this->old)->mapWithKeys(fn (array $row): array => [$row['enrollment']->student_id => $row['suggestion']]);

        $this->assertSame(['action' => 'promote', 'class_id' => $this->jss2->id], $suggestions[$pass->id]);
        $this->assertSame(['action' => 'repeat', 'class_id' => $this->jss1->id], $suggestions[$fail->id]);
        $this->assertSame(['action' => 'graduate', 'class_id' => null], $suggestions[$last->id]);
        $this->assertSame('promote', $suggestions[$none->id]['action']);
    }

    public function test_pass_mark_comes_from_settings_and_boundary_passes(): void
    {
        $student = $this->enrol($this->jss1, 40);

        $this->assertSame('promote', app(PromotionService::class)->candidates($this->old)->first()['suggestion']['action']);

        Setting::put(['promotion_pass_mark' => 45]);
        $this->assertSame('repeat', app(PromotionService::class)->candidates($this->old)->first()['suggestion']['action']);
        $this->assertNotNull($student);
    }

    public function test_promotion_creates_next_session_enrollments_and_keeps_history(): void
    {
        $promoted = $this->enrol($this->jss1, 60);
        $repeating = $this->enrol($this->jss1, 20);
        $graduating = $this->enrol($this->sss3, 70);
        $leaving = $this->enrol($this->jss1, 50);

        $counts = app(PromotionService::class)->apply($this->old, $this->new, [
            $promoted->id => ['action' => 'promote', 'class_id' => $this->jss2->id],
            $repeating->id => ['action' => 'repeat'],
            $graduating->id => ['action' => 'graduate'],
            $leaving->id => ['action' => 'withdraw'],
        ]);

        $this->assertSame(['promote' => 1, 'repeat' => 1, 'graduate' => 1, 'withdraw' => 1, 'skipped' => 0], $counts);

        $this->assertSame($this->jss2->id, Enrollment::query()->where(['student_id' => $promoted->id, 'academic_session_id' => $this->new->id])->value('school_class_id'));
        $this->assertSame($this->jss1->id, Enrollment::query()->where(['student_id' => $repeating->id, 'academic_session_id' => $this->new->id])->value('school_class_id'));
        $this->assertDatabaseMissing('enrollments', ['student_id' => $graduating->id, 'academic_session_id' => $this->new->id]);
        $this->assertDatabaseMissing('enrollments', ['student_id' => $leaving->id, 'academic_session_id' => $this->new->id]);

        // Class history is untouched and records the outcome.
        $this->assertDatabaseHas('enrollments', ['student_id' => $promoted->id, 'academic_session_id' => $this->old->id, 'school_class_id' => $this->jss1->id, 'outcome' => 'promoted']);
        $this->assertDatabaseHas('enrollments', ['student_id' => $repeating->id, 'academic_session_id' => $this->old->id, 'outcome' => 'repeated']);
        $this->assertDatabaseHas('enrollments', ['student_id' => $graduating->id, 'academic_session_id' => $this->old->id, 'outcome' => 'graduated']);

        $this->assertSame('graduated', $graduating->fresh()->status);
        $this->assertSame('withdrawn', $leaving->fresh()->status);
        $this->assertFalse($leaving->user->fresh()->is_active);
        $this->assertSame('active', $promoted->fresh()->status);
    }

    public function test_resubmitting_never_promotes_anyone_twice(): void
    {
        $student = $this->enrol($this->jss1, 60);
        $service = app(PromotionService::class);

        $service->apply($this->old, $this->new, [$student->id => ['action' => 'promote', 'class_id' => $this->jss2->id]]);
        $again = $service->apply($this->old, $this->new, [$student->id => ['action' => 'repeat']]);

        $this->assertSame(1, $again['skipped']);
        $this->assertSame(1, Enrollment::query()->where(['student_id' => $student->id, 'academic_session_id' => $this->new->id])->count());
        $this->assertSame($this->jss2->id, Enrollment::query()->where(['student_id' => $student->id, 'academic_session_id' => $this->new->id])->value('school_class_id'));
    }

    public function test_elective_registrations_carry_over_only_where_the_new_class_offers_them(): void
    {
        $physics = Subject::factory()->create();
        $french = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => $this->jss2->id, 'subject_id' => $physics->id, 'is_elective' => true]);
        ClassSubject::query()->create(['school_class_id' => $this->jss2->id, 'subject_id' => $french->id, 'is_elective' => false]);
        $student = $this->enrol($this->jss1, 60);
        $student->electives()->attach([$physics->id, $french->id], ['academic_session_id' => $this->old->id]);

        app(PromotionService::class)->apply($this->old, $this->new, [$student->id => ['action' => 'promote', 'class_id' => $this->jss2->id]]);

        $this->assertDatabaseHas('student_subject', ['student_id' => $student->id, 'subject_id' => $physics->id, 'academic_session_id' => $this->new->id]);
        $this->assertDatabaseMissing('student_subject', ['student_id' => $student->id, 'subject_id' => $french->id, 'academic_session_id' => $this->new->id]);
        $this->assertDatabaseHas('student_subject', ['student_id' => $student->id, 'subject_id' => $french->id, 'academic_session_id' => $this->old->id]);
    }

    public function test_screen_lists_students_with_averages_and_the_new_session_step(): void
    {
        $this->enrol($this->jss1, 61.5, ['first_name' => 'Tolu', 'last_name' => 'Adebayo']);

        $this->actingAs($this->admin())->get(route('admin.promotion.index'))
            ->assertOk()->assertSee('Adebayo Tolu')->assertSee('Average 61.5%')->assertSee('2027/2028 exists');
    }

    public function test_screen_asks_for_a_new_session_when_none_exists(): void
    {
        $this->new->terms()->delete();
        $this->new->delete();
        $this->enrol($this->jss1, 61.5);

        $this->actingAs($this->admin())->get(route('admin.promotion.index'))->assertOk()->assertSee('Create the next session first');
    }

    public function test_submitting_the_form_promotes_and_can_activate_the_new_first_term(): void
    {
        $student = $this->enrol($this->jss1, 60);

        $this->actingAs($this->admin())
            ->post(route('admin.promotion.store', $this->old), $this->payload([$student->id => ['action' => 'promote', 'class_id' => $this->jss2->id]], ['activate' => '1']))
            ->assertRedirect(route('admin.promotion.index', $this->old))
            ->assertSessionHas('status', 'Promotion done: 1 promoted, 0 repeating, 0 graduating, 0 withdrawn. 2027/2028 · 1st Term is now the active term.');

        $firstTerm = Term::query()->where('academic_session_id', $this->new->id)->where('term', 1)->first();
        $this->assertSame($firstTerm->id, config('school.active_term_id'));
        $this->assertDatabaseHas('class_terms', ['term_id' => $firstTerm->id, 'school_class_id' => $this->jss2->id]);
    }

    public function test_a_promoted_student_needs_a_destination_class_and_a_real_action(): void
    {
        $student = $this->enrol($this->jss1, 60);

        $this->actingAs($this->admin())->post(route('admin.promotion.store', $this->old), $this->payload([$student->id => ['action' => 'promote']]))
            ->assertSessionHasErrors("decisions.{$student->id}.class_id");
        $this->actingAs($this->admin())->post(route('admin.promotion.store', $this->old), $this->payload([$student->id => ['action' => 'teleport']]))
            ->assertSessionHasErrors("decisions.{$student->id}.action");
        $this->actingAs($this->admin())->post(route('admin.promotion.store', $this->old), ['target_id' => $this->old->id, 'decisions' => [$student->id => ['action' => 'repeat']]])
            ->assertSessionHasErrors(['target_id' => 'Choose a different session to promote into.']);

        $this->assertSame(1, Enrollment::query()->where('student_id', $student->id)->count());
    }

    public function test_staff_cannot_promote(): void
    {
        $student = $this->enrol($this->jss1, 60);

        $this->actingAs(User::factory()->staff()->create())->post(route('admin.promotion.store', $this->old), $this->payload([$student->id => ['action' => 'repeat']]))->assertForbidden();
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.promotion.index'))->assertForbidden();
    }
}
