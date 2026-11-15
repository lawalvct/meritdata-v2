<?php

namespace Tests\Feature\Services;

use App\Models\AssessmentScheme;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class CurrentTermTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_there_is_no_active_term_until_one_is_activated(): void
    {
        $this->assertFalse(app(CurrentTerm::class)->exists());
        $this->assertNull(app(CurrentTerm::class)->classTermFor(SchoolClass::factory()->create()));
    }

    public function test_activating_a_term_stores_it_and_copies_each_active_class_formula(): void
    {
        $default = $this->defaultScheme();
        $override = AssessmentScheme::factory()->withSlots(['ca1' => [40, 40], 'exam' => [60, 60]])->create();
        $usesDefault = SchoolClass::factory()->create();
        $overridden = SchoolClass::factory()->create(['assessment_scheme_id' => $override->id]);
        $inactive = SchoolClass::factory()->inactive()->create();

        $term = $this->activateTerm(2);

        $this->assertSame($term->id, config('school.active_term_id'));
        $this->assertSame($term->academic_session_id, config('school.active_session_id'));
        $this->assertSame($term->id, app(CurrentTerm::class)->term()->id);

        $this->assertSame($default->components, ClassTerm::query()->where('school_class_id', $usesDefault->id)->value('scheme'));
        $this->assertSame($override->components, ClassTerm::query()->where('school_class_id', $overridden->id)->value('scheme'));
        $this->assertFalse(ClassTerm::query()->where('school_class_id', $inactive->id)->exists());
    }

    public function test_class_added_mid_term_gets_its_copy_on_first_use(): void
    {
        $this->defaultScheme();
        $term = $this->activateTerm();
        $class = SchoolClass::factory()->create();

        $classTerm = app(CurrentTerm::class)->classTermFor($class);

        $this->assertSame($term->id, $classTerm->term_id);
        $this->assertSame(1, ClassTerm::query()->where('school_class_id', $class->id)->count());
    }
}
