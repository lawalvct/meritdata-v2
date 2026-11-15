<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class SubjectControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_subject_is_added_with_an_uppercase_code(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.subjects.store'), ['name' => 'Further Mathematics', 'code' => ' fma ', 'is_active' => '1'])
            ->assertRedirect(route('admin.subjects.index'));

        $this->assertDatabaseHas('subjects', ['name' => 'Further Mathematics', 'code' => 'FMA', 'is_active' => true]);
    }

    public function test_codes_must_be_unique(): void
    {
        Subject::factory()->create(['code' => 'MTH']);

        $this->actingAs($this->admin())
            ->post(route('admin.subjects.store'), ['name' => 'Maths 2', 'code' => 'mth'])
            ->assertSessionHasErrors('code');
    }

    public function test_subject_offered_by_a_class_cannot_be_deleted(): void
    {
        $subject = Subject::factory()->create();
        ClassSubject::query()->create(['school_class_id' => SchoolClass::factory()->create()->id, 'subject_id' => $subject->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertSessionHas('error');

        $this->assertModelExists($subject);
    }

    public function test_unused_subject_is_deleted(): void
    {
        $subject = Subject::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'));

        $this->assertModelMissing($subject);
    }

    public function test_subject_pages_render(): void
    {
        $subject = Subject::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.subjects.index'))->assertOk()->assertSee($subject->name);
        $this->actingAs($this->admin())->get(route('admin.subjects.create'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.subjects.edit', $subject))->assertOk();
    }
}
