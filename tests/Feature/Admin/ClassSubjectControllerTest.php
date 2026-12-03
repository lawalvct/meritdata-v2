<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ClassSubjectControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_ticked_subjects_are_offered_with_teacher_elective_flag_and_order(): void
    {
        $class = SchoolClass::factory()->create();
        [$maths, $physics, $french] = Subject::factory()->count(3)->create();
        $teacher = User::factory()->staff()->create();
        ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $french->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.classes.subjects.update', $class), ['subjects' => [
                $maths->id => ['offered' => '1', 'teacher_id' => $teacher->id, 'is_elective' => '0', 'sort_order' => '1'],
                $physics->id => ['offered' => '1', 'teacher_id' => '', 'is_elective' => '1', 'sort_order' => '2'],
                $french->id => ['offered' => '0', 'teacher_id' => '', 'is_elective' => '0', 'sort_order' => '3'],
            ]])
            ->assertRedirect(route('admin.classes.show', $class))
            ->assertSessionHas('status', "Subjects for {$class->name} saved (2 offered).");

        $this->assertDatabaseHas('class_subject', ['school_class_id' => $class->id, 'subject_id' => $maths->id, 'teacher_id' => $teacher->id, 'is_elective' => false, 'sort_order' => 1]);
        $this->assertDatabaseHas('class_subject', ['school_class_id' => $class->id, 'subject_id' => $physics->id, 'teacher_id' => null, 'is_elective' => true]);
        $this->assertDatabaseMissing('class_subject', ['school_class_id' => $class->id, 'subject_id' => $french->id]);
    }

    public function test_parent_cannot_be_given_a_subject(): void
    {
        $class = SchoolClass::factory()->create();
        $subject = Subject::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.classes.subjects.update', $class), ['subjects' => [
                $subject->id => ['offered' => '1', 'teacher_id' => User::factory()->parent()->create()->id],
            ]])
            ->assertSessionHasErrors("subjects.{$subject->id}.teacher_id");
    }

    public function test_a_deleted_login_cannot_be_assigned_as_subject_teacher(): void
    {
        $class = SchoolClass::factory()->create();
        $subject = Subject::factory()->create();
        $teacher = User::factory()->staff()->create(['deleted_at' => now()]);

        $this->actingAs($this->admin())->put(route('admin.classes.subjects.update', $class), ['subjects' => [
            $subject->id => ['offered' => '1', 'teacher_id' => $teacher->id],
        ]])->assertSessionHasErrors("subjects.{$subject->id}.teacher_id");

        $this->assertDatabaseMissing('class_subject', ['school_class_id' => $class->id, 'subject_id' => $subject->id]);
    }
}
