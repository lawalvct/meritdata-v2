<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class StaffAssignmentTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_staff_edit_provides_class_and_subject_options_for_assignments(): void
    {
        $staff = Staff::factory()->create();
        $class = SchoolClass::factory()->create(['name' => 'JSS 1']);
        ClassSubject::query()->create([
            'school_class_id' => $class->id,
            'subject_id' => Subject::factory()->create(['name' => 'Physics'])->id,
        ]);

        $this->actingAs($this->admin())->get(route('admin.staff.edit', $staff))
            ->assertOk()
            ->assertSeeHtml('classes: JSON.parse(')
            ->assertSee(['JSS 1', 'Physics']);
    }

    public function test_admin_assigns_and_removes_a_subject_from_the_staff_page(): void
    {
        $staff = Staff::factory()->create();
        $class = SchoolClass::factory()->create(['name' => 'JSS 1']);
        $classSubject = ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => Subject::factory()->create(['name' => 'Physics'])->id]);

        $this->actingAs($this->admin())->post(route('admin.staff.subjects.store', $staff), ['class_subject_id' => $classSubject->id])
            ->assertSessionHas('status', "{$staff->user->name} now teaches Physics in JSS 1.");
        $this->assertSame($staff->user_id, $classSubject->fresh()->teacher_id);

        $this->actingAs($this->admin())->get(route('admin.staff.edit', $staff))->assertOk()->assertSee('Physics')->assertSee('Teaching assignments');

        $this->actingAs($this->admin())->delete(route('admin.staff.subjects.destroy', [$staff, $classSubject]));
        $this->assertNull($classSubject->fresh()->teacher_id);
    }

    public function test_assigning_a_subject_replaces_its_previous_teacher(): void
    {
        $old = Staff::factory()->create();
        $new = Staff::factory()->create();
        $classSubject = ClassSubject::query()->create(['school_class_id' => SchoolClass::factory()->create()->id, 'subject_id' => Subject::factory()->create()->id, 'teacher_id' => $old->user_id]);

        $this->actingAs($this->admin())->post(route('admin.staff.subjects.store', $new), ['class_subject_id' => $classSubject->id]);

        $this->assertSame($new->user_id, $classSubject->fresh()->teacher_id);
    }

    public function test_the_assigned_teacher_can_then_open_the_score_sheet(): void
    {
        $this->defaultScheme();
        $this->activateTerm();
        $staff = Staff::factory()->create();
        $classSubject = ClassSubject::query()->create(['school_class_id' => SchoolClass::factory()->create()->id, 'subject_id' => Subject::factory()->create()->id]);

        $this->actingAs($staff->user)->get(route('staff.scores.edit', $classSubject))->assertForbidden();
        $this->actingAs($this->admin())->post(route('admin.staff.subjects.store', $staff), ['class_subject_id' => $classSubject->id]);
        $this->actingAs($staff->user)->get(route('staff.scores.edit', $classSubject))->assertOk();
    }

    public function test_admin_sets_and_clears_the_class_teacher_including_this_terms_copy(): void
    {
        $this->defaultScheme();
        $this->activateTerm();
        $staff = Staff::factory()->create();
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.staff.class.store', $staff), ['school_class_id' => $class->id])->assertSessionHas('status');
        $this->assertSame($staff->user_id, $class->fresh()->class_teacher_id);
        $this->assertDatabaseHas('class_terms', ['school_class_id' => $class->id, 'class_teacher_id' => $staff->user_id]);

        $this->actingAs($this->admin())->delete(route('admin.staff.class.destroy', [$staff, $class]));
        $this->assertNull($class->fresh()->class_teacher_id);
        $this->assertDatabaseHas('class_terms', ['school_class_id' => $class->id, 'class_teacher_id' => null]);
    }

    public function test_removal_only_works_for_the_person_assigned_and_staff_cannot_assign(): void
    {
        $staff = Staff::factory()->create();
        $other = Staff::factory()->create();
        $classSubject = ClassSubject::query()->create(['school_class_id' => SchoolClass::factory()->create()->id, 'subject_id' => Subject::factory()->create()->id, 'teacher_id' => $other->user_id]);

        $this->actingAs($this->admin())->delete(route('admin.staff.subjects.destroy', [$staff, $classSubject]))->assertNotFound();
        $this->actingAs(User::factory()->staff()->create())->post(route('admin.staff.subjects.store', $staff), ['class_subject_id' => $classSubject->id])->assertForbidden();
        $this->assertSame($other->user_id, $classSubject->fresh()->teacher_id);
    }
}
