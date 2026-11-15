<?php

namespace Tests\Feature\Admin;

use App\Models\Grade;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class GradeControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_school_wide_scale_is_replaced(): void
    {
        Grade::query()->create(['min_score' => 0, 'max_score' => 100, 'grade' => 'X', 'remark' => 'Old']);

        $this->actingAs($this->admin())
            ->put(route('admin.settings.grades.update'), ['rows' => [
                ['min_score' => 50, 'max_score' => 100, 'grade' => 'p', 'remark' => 'Pass'],
                ['min_score' => 0, 'max_score' => 49.99, 'grade' => 'f', 'remark' => 'Fail'],
            ]])
            ->assertRedirect(route('admin.settings.grades.edit'))
            ->assertSessionHas('status', 'School-wide grading scale saved.');

        $this->assertSame(['F', 'P'], Grade::query()->whereNull('section_id')->orderBy('min_score')->pluck('grade')->all());
    }

    public function test_scale_must_start_at_zero(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.grades.update'), ['rows' => [
                ['min_score' => 40, 'max_score' => 100, 'grade' => 'P', 'remark' => 'Pass'],
            ]])
            ->assertSessionHasErrors(['rows' => 'The lowest grade must start at 0 so every score gets a grade.']);
    }

    public function test_school_wide_scale_cannot_be_emptied(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.grades.update'), ['rows' => []])
            ->assertSessionHasErrors(['rows' => 'The school-wide scale needs at least one grade.']);
    }

    public function test_emptying_a_section_scale_falls_back_to_the_school_wide_scale(): void
    {
        $section = Section::factory()->create();
        Grade::query()->create(['section_id' => $section->id, 'min_score' => 0, 'max_score' => 100, 'grade' => 'S', 'remark' => 'Section']);
        Grade::query()->create(['min_score' => 0, 'max_score' => 100, 'grade' => 'W', 'remark' => 'Wide']);

        $this->actingAs($this->admin())
            ->put(route('admin.settings.grades.update'), ['section_id' => $section->id])
            ->assertSessionHas('status', 'This section now uses the school-wide scale.');

        $this->assertFalse(Grade::query()->where('section_id', $section->id)->exists());
        $this->assertTrue(Grade::query()->whereNull('section_id')->exists());
    }

    public function test_grading_pages_render(): void
    {
        $section = Section::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.settings.grades.edit'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.settings.grades.edit', ['section' => $section->id]))->assertOk()->assertSee($section->name.' scale');
        $this->actingAs($this->admin())->get(route('admin.settings.comments.edit'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.settings.sections.index'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.settings.edit'))->assertOk();
    }
}
