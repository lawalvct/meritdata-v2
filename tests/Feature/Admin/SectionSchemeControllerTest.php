<?php

namespace Tests\Feature\Admin;

use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\CurrentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class SectionSchemeControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_formula_is_set_on_every_class_in_the_chosen_section_only(): void
    {
        $this->defaultScheme();
        $nursery = Section::factory()->create();
        $nurseryClasses = SchoolClass::factory()->count(2)->for($nursery)->create();
        $otherClass = SchoolClass::factory()->create();
        $this->activateTerm();
        $scheme = AssessmentScheme::factory()->withSlots(['ca1' => [40, 40], 'exam' => [60, 60]])->create();

        $this->actingAs($this->admin())
            ->put(route('admin.schemes.section', $scheme), ['section_id' => $nursery->id, 'apply_to_active' => '1'])
            ->assertRedirect(route('admin.schemes.index'))
            ->assertSessionHas('status');

        foreach ($nurseryClasses as $class) {
            $this->assertSame($scheme->id, $class->fresh()->assessment_scheme_id);
            $this->assertSame($scheme->components, app(CurrentTerm::class)->classTermFor($class)->scheme);
        }

        $this->assertNull($otherClass->fresh()->assessment_scheme_id);
    }

    public function test_a_section_must_be_chosen(): void
    {
        $scheme = AssessmentScheme::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.schemes.section', $scheme), [])
            ->assertSessionHasErrors(['section_id' => 'Choose a section.']);
    }
}
