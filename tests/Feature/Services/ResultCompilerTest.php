<?php

namespace Tests\Feature\Services;

use App\Models\AssessmentScheme;
use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Services\CurrentTerm;
use App\Services\ResultCompiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ResultCompilerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private SchoolClass $class;

    private Term $term;

    /** @var array<string, Subject> */
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]);
        $this->term = $this->activateTerm(1);
        $this->class = SchoolClass::factory()->create();
        app(CurrentTerm::class)->classTermFor($this->class);

        foreach (['maths' => false, 'english' => false, 'physics' => true] as $key => $elective) {
            $this->subjects[$key] = Subject::factory()->create();
            ClassSubject::query()->create(['school_class_id' => $this->class->id, 'subject_id' => $this->subjects[$key]->id, 'is_elective' => $elective]);
        }
    }

    private function student(): Student
    {
        $student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $this->term->academic_session_id, 'school_class_id' => $this->class->id]);

        return $student;
    }

    /**
     * @param  array<string, float|null>  $raw
     * @param  list<string>  $absent
     */
    private function score(Student $student, string $subject, ?float $total, array $raw = ['ca1' => 10, 'ca2' => 10, 'exam' => 30], array $absent = [], ?Term $term = null): Score
    {
        return Score::factory()->create([
            'term_id' => ($term ?? $this->term)->id, 'student_id' => $student->id, 'subject_id' => $this->subjects[$subject]->id,
            'school_class_id' => $this->class->id, 'total' => $total, 'absent' => $absent ?: null, 'ca1' => $raw['ca1'] ?? null, 'ca2' => $raw['ca2'] ?? null, 'exam' => $raw['exam'] ?? null,
        ]);
    }

    private function compile(): void
    {
        app(ResultCompiler::class)->compile(ClassTerm::query()->where('term_id', $this->term->id)->where('school_class_id', $this->class->id)->firstOrFail());
    }

    private function termResult(Student $student, ?Term $term = null): TermResult
    {
        return TermResult::query()->where('term_id', ($term ?? $this->term)->id)->where('student_id', $student->id)->firstOrFail();
    }

    public function test_average_uses_only_subjects_with_a_score_and_blank_rows_are_not_counted(): void
    {
        $student = $this->student();
        $this->score($student, 'maths', 80);
        $this->score($student, 'english', 60);

        $this->compile();

        $result = $this->termResult($student);
        $this->assertSame(2, $result->subjects_counted);
        $this->assertEquals(140, $result->total);
        $this->assertEquals(70, $result->average);
    }

    public function test_abs_and_zero_are_counted_as_zero(): void
    {
        $student = $this->student();
        $this->score($student, 'maths', 90);
        $this->score($student, 'english', 0.0, ['ca1' => null, 'ca2' => null, 'exam' => null], ['ca1', 'ca2', 'exam']);

        $this->compile();

        $this->assertSame(2, $this->termResult($student)->subjects_counted);
        $this->assertEquals(45, $this->termResult($student)->average);
    }

    public function test_unregistered_elective_is_ignored_and_registered_elective_counts(): void
    {
        $takes = $this->student();
        $skips = $this->student();
        $takes->electives()->attach($this->subjects['physics']->id, ['academic_session_id' => $this->term->academic_session_id]);
        foreach ([$takes, $skips] as $student) {
            $this->score($student, 'maths', 60);
            $this->score($student, 'english', 60);
        }
        $this->score($takes, 'physics', 90);
        $this->score($skips, 'physics', 100);

        $this->compile();

        $this->assertSame(3, $this->termResult($takes)->subjects_counted);
        $this->assertEquals(70, $this->termResult($takes)->average);
        $this->assertSame(2, $this->termResult($skips)->subjects_counted);
        $this->assertEquals(60, $this->termResult($skips)->average);
    }

    public function test_positions_share_ties_and_leave_unscored_students_unranked(): void
    {
        $scores = [90, 80, 80, 70];
        $students = [];
        foreach ($scores as $total) {
            $students[] = $student = $this->student();
            $this->score($student, 'maths', $total);
            $this->score($student, 'english', $total);
        }
        $none = $this->student();

        $this->compile();

        $this->assertSame([1, 2, 2, 4], array_map(fn (Student $s): ?int => $this->termResult($s)->position, $students));
        $this->assertNull($this->termResult($none)->position);
        $this->assertSame(5, $this->termResult($none)->class_size);
        $this->assertSame([1, 2, 2, 4], Score::query()->where('subject_id', $this->subjects['maths']->id)->orderByDesc('total')->pluck('position')->all());
    }

    public function test_provisional_when_registered_subjects_are_blank_or_a_component_is_missing(): void
    {
        $complete = $this->student();
        $missingSubject = $this->student();
        $partial = $this->student();

        foreach (['maths', 'english'] as $subject) {
            $this->score($complete, $subject, 70);
            $this->score($partial, $subject, 70);
        }
        $this->score($missingSubject, 'maths', 70);
        Score::query()->where('student_id', $partial->id)->where('subject_id', $this->subjects['english']->id)->update(['exam' => null]);

        $this->compile();

        $this->assertFalse($this->termResult($complete)->is_provisional);
        $this->assertTrue($this->termResult($missingSubject)->is_provisional);
        $this->assertTrue($this->termResult($partial)->is_provisional);
    }

    public function test_saving_attendance_before_compiling_is_kept_when_totals_are_calculated(): void
    {
        $student = $this->student();
        TermResult::query()->create(['term_id' => $this->term->id, 'student_id' => $student->id, 'school_class_id' => $this->class->id, 'times_present' => 55, 'teacher_remark' => 'Keep going']);
        $this->score($student, 'maths', 50);

        $this->compile();

        $this->assertSame(55, $this->termResult($student)->times_present);
        $this->assertSame('Keep going', $this->termResult($student)->teacher_remark);
    }

    public function test_third_term_cumulative_uses_terms_of_its_own_session_and_rebalances_missing_terms(): void
    {
        $session = $this->term->academicSession;
        $second = $session->terms()->where('term', 2)->first();
        $third = $session->terms()->where('term', 3)->first();
        $other = $this->academicSession('2030/2031');
        $otherFirst = $other->terms()->where('term', 1)->first();

        $full = $this->student();
        $joinedLate = $this->student();

        $this->score($full, 'maths', 40, term: $this->term);
        $this->score($full, 'maths', 50, term: $second);
        $this->score($joinedLate, 'maths', 50, term: $second);
        // Another session's 1st term must never leak into this session's cumulative.
        $this->score($joinedLate, 'maths', 100, term: $otherFirst);

        app(CurrentTerm::class)->activate($third);
        $this->term = $third;
        app(CurrentTerm::class)->classTermFor($this->class);
        $this->score($full, 'maths', 60, term: $third);
        $this->score($joinedLate, 'maths', 80, term: $third);

        $this->compile();

        $this->assertEquals(50, $this->termResult($full)->cumulative_average);
        $this->assertEquals(65, $this->termResult($joinedLate)->cumulative_average);
    }

    public function test_cumulative_respects_the_formulas_term_weights(): void
    {
        $session = $this->term->academicSession;
        AssessmentScheme::default()->update(['term_weights' => ['1' => 1, '2' => 1, '3' => 2]]);
        $student = $this->student();
        $this->score($student, 'maths', 30, term: $this->term);

        $third = $session->terms()->where('term', 3)->first();
        app(CurrentTerm::class)->activate($third);
        $this->term = $third;
        app(CurrentTerm::class)->classTermFor($this->class);
        $this->score($student, 'maths', 60, term: $third);

        $this->compile();

        $this->assertEquals(50, $this->termResult($student)->cumulative_average);
    }

    public function test_cumulative_is_only_set_in_third_term(): void
    {
        $student = $this->student();
        $this->score($student, 'maths', 60);

        $this->compile();

        $this->assertNull($this->termResult($student)->cumulative_average);
    }

    public function test_results_compile_command_recalculates_the_active_term(): void
    {
        $student = $this->student();
        $this->score($student, 'maths', 70);

        $this->artisan('results:compile')->expectsOutputToContain('Compiled 1 class(es)')->assertSuccessful();

        $this->assertEquals(70, $this->termResult($student)->average);
    }
}
