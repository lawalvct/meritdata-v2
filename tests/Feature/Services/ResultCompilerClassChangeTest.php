<?php

namespace Tests\Feature\Services;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TermResult;
use App\Services\CurrentTerm;
use App\Services\ResultCompiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ResultCompilerClassChangeTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_a_student_who_changed_class_keeps_each_terms_results_in_the_class_they_were_scored_in(): void
    {
        $this->defaultScheme();
        $session = $this->academicSession();
        $first = $this->activateTerm(1, $session);
        $second = $session->terms()->where('term', 2)->first();
        $early = SchoolClass::factory()->create(['name' => 'Early']);
        $late = SchoolClass::factory()->create(['name' => 'Late']);
        $subject = Subject::factory()->create();
        foreach ([$early, $late] as $class) {
            ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $subject->id]);
            app(CurrentTerm::class)->classTermFor($class);
        }
        app(CurrentTerm::class)->classTermFor($early, $second);
        app(CurrentTerm::class)->classTermFor($late, $second);

        $student = Student::factory()->create();
        // Year-end enrolment is the later class; the first term was spent in the early class.
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $session->id, 'school_class_id' => $late->id]);
        Score::factory()->create(['term_id' => $first->id, 'student_id' => $student->id, 'subject_id' => $subject->id, 'school_class_id' => $early->id, 'total' => 55]);
        Score::factory()->create(['term_id' => $second->id, 'student_id' => $student->id, 'subject_id' => $subject->id, 'school_class_id' => $late->id, 'total' => 65]);

        $compiler = app(ResultCompiler::class);
        // Either order must give the same answer.
        foreach ([[$early, $late], [$late, $early]] as $order) {
            foreach ($order as $class) {
                foreach ([$first, $second] as $term) {
                    $compiler->compile(ClassTerm::query()->where('term_id', $term->id)->where('school_class_id', $class->id)->firstOrFail());
                }
            }

            $one = TermResult::query()->where('term_id', $first->id)->where('student_id', $student->id)->firstOrFail();
            $two = TermResult::query()->where('term_id', $second->id)->where('student_id', $student->id)->firstOrFail();

            $this->assertSame([$early->id, 1], [$one->school_class_id, $one->subjects_counted]);
            $this->assertEquals(55, $one->average);
            $this->assertSame([$late->id, 1], [$two->school_class_id, $two->subjects_counted]);
            $this->assertEquals(65, $two->average);
        }
    }
}
