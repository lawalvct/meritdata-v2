<?php

namespace Tests\Feature\Admin;

use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\CurrentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ClassControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_new_class_gets_its_formula_copy_for_the_active_term(): void
    {
        $scheme = $this->defaultScheme();
        $term = $this->activateTerm();
        $section = Section::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.classes.store'), [
            'section_id' => $section->id,
            'name' => 'JSS 1A',
            'level' => 11,
            'is_active' => '1',
        ]);

        $class = SchoolClass::query()->where('name', 'JSS 1A')->firstOrFail();
        $response->assertRedirect(route('admin.classes.show', $class));
        $this->assertDatabaseHas('class_terms', ['term_id' => $term->id, 'school_class_id' => $class->id]);
        $this->assertSame($scheme->components, $class->classTerms()->first()->scheme);
    }

    public function test_changing_class_teacher_updates_the_active_term_copy(): void
    {
        $this->defaultScheme();
        $class = SchoolClass::factory()->create();
        $this->activateTerm();
        $teacher = User::factory()->staff()->create();

        $this->actingAs($this->admin())->put(route('admin.classes.update', $class), [
            'section_id' => $class->section_id,
            'name' => $class->name,
            'level' => $class->level,
            'class_teacher_id' => $teacher->id,
            'is_active' => '1',
        ])->assertRedirect(route('admin.classes.show', $class));

        $this->assertSame($teacher->id, app(CurrentTerm::class)->classTermFor($class)->class_teacher_id);
    }

    public function test_choosing_a_formula_override_can_update_the_active_term(): void
    {
        $this->defaultScheme();
        $override = AssessmentScheme::factory()->withSlots(['ca1' => [40, 40], 'exam' => [60, 60]])->create();
        $class = SchoolClass::factory()->create();
        $this->activateTerm();

        $this->actingAs($this->admin())->put(route('admin.classes.update', $class), [
            'section_id' => $class->section_id,
            'name' => $class->name,
            'level' => $class->level,
            'assessment_scheme_id' => $override->id,
            'is_active' => '1',
            'apply_to_active' => '1',
        ]);

        $this->assertSame($override->components, app(CurrentTerm::class)->classTermFor($class)->scheme);
    }

    public function test_students_cannot_be_class_teachers(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.classes.update', $class), [
            'section_id' => $class->section_id,
            'name' => $class->name,
            'level' => $class->level,
            'class_teacher_id' => User::factory()->student()->create()->id,
        ])->assertSessionHasErrors('class_teacher_id');
    }

    public function test_a_deleted_login_cannot_be_assigned_as_class_teacher(): void
    {
        $class = SchoolClass::factory()->create();
        $teacher = User::factory()->staff()->create(['deleted_at' => now()]);

        $this->actingAs($this->admin())->put(route('admin.classes.update', $class), [
            'section_id' => $class->section_id,
            'name' => $class->name,
            'level' => $class->level,
            'class_teacher_id' => $teacher->id,
        ])->assertSessionHasErrors('class_teacher_id');

        $this->assertNull($class->fresh()->class_teacher_id);
    }

    public function test_class_cannot_promote_into_itself(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.classes.update', $class), [
            'section_id' => $class->section_id,
            'name' => $class->name,
            'level' => $class->level,
            'next_class_id' => $class->id,
        ])->assertSessionHasErrors(['next_class_id' => 'A class cannot be promoted into itself.']);
    }

    public function test_class_pages_render(): void
    {
        $this->defaultScheme();
        $this->activateTerm();
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.classes.index'))->assertOk()->assertSee($class->name);
        $this->actingAs($this->admin())->get(route('admin.classes.create'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.classes.show', $class))->assertOk()->assertSee('Subjects and teachers');
        $this->actingAs($this->admin())->get(route('admin.classes.edit', $class))->assertOk();
    }
}
