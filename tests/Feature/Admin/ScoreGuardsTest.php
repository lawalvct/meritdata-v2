<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ScoreGuardsTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_a_subject_with_scores_cannot_be_removed_from_its_class(): void
    {
        $this->defaultScheme();
        $this->activateTerm();
        $class = SchoolClass::factory()->create();
        $subject = Subject::factory()->create(['name' => 'Scored Subject']);
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $subject->id]);
        Score::factory()->create(['term_id' => config('school.active_term_id'), 'student_id' => Student::factory()->create()->id, 'subject_id' => $subject->id, 'school_class_id' => $class->id]);

        $this->actingAs($this->admin())->put(route('admin.classes.subjects.update', $class), ['subjects' => [$subject->id => ['offered' => '0']]])
            ->assertSessionHas('error', 'These subjects already have scores and cannot be removed: Scored Subject.');

        $this->assertDatabaseHas('class_subject', ['school_class_id' => $class->id, 'subject_id' => $subject->id]);
    }

    public function test_an_elective_registration_with_scores_cannot_be_unticked(): void
    {
        $this->defaultScheme();
        $this->activateTerm();
        $sessionId = config('school.active_session_id');
        $class = SchoolClass::factory()->create();
        $subject = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $subject->id, 'is_elective' => true]);
        $student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $sessionId, 'school_class_id' => $class->id]);
        $student->electives()->attach($subject->id, ['academic_session_id' => $sessionId]);
        Score::factory()->create(['term_id' => config('school.active_term_id'), 'student_id' => $student->id, 'subject_id' => $subject->id, 'school_class_id' => $class->id]);

        $this->actingAs($this->admin())->put(route('admin.classes.electives.update', $class), ['registered' => []])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('student_subject', 1);
    }
}
