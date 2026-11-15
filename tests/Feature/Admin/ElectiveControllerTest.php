<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ElectiveControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_registration_saves_only_electives_of_the_class_for_its_enrolled_students(): void
    {
        $this->activateTerm();
        $sessionId = config('school.active_session_id');
        $class = SchoolClass::factory()->create();
        $physics = Subject::factory()->create();
        $maths = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $physics->id, 'is_elective' => true]);
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $maths->id, 'is_elective' => false]);
        $inClass = Student::factory()->create();
        $elsewhere = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $inClass->id, 'academic_session_id' => $sessionId, 'school_class_id' => $class->id]);

        $this->actingAs($this->admin())->put(route('admin.classes.electives.update', $class), ['registered' => [
            $inClass->id => [$physics->id => '1', $maths->id => '1'],
            $elsewhere->id => [$physics->id => '1'],
        ]])->assertRedirect(route('admin.classes.electives.edit', $class))
            ->assertSessionHas('status', "Elective registration for {$class->name} saved (1 registrations).");

        $this->assertDatabaseHas('student_subject', ['student_id' => $inClass->id, 'subject_id' => $physics->id, 'academic_session_id' => $sessionId]);
        $this->assertDatabaseMissing('student_subject', ['subject_id' => $maths->id]);
        $this->assertDatabaseMissing('student_subject', ['student_id' => $elsewhere->id]);
    }

    public function test_unticking_removes_a_registration(): void
    {
        $this->activateTerm();
        $sessionId = config('school.active_session_id');
        $class = SchoolClass::factory()->create();
        $physics = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $physics->id, 'is_elective' => true]);
        $student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $sessionId, 'school_class_id' => $class->id]);
        $student->electives()->attach($physics->id, ['academic_session_id' => $sessionId]);

        $this->actingAs($this->admin())->put(route('admin.classes.electives.update', $class), ['registered' => []]);

        $this->assertDatabaseCount('student_subject', 0);
    }

    public function test_grid_renders_with_students_and_electives(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create();
        $physics = Subject::factory()->create(['name' => 'Physics Test']);
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $physics->id, 'is_elective' => true]);
        $student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => config('school.active_session_id'), 'school_class_id' => $class->id]);

        $this->actingAs($this->admin())->get(route('admin.classes.electives.edit', $class))
            ->assertOk()->assertSee('Physics Test')->assertSee($student->full_name);
    }
}
