<?php

namespace Tests\Feature\Admin;

use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class DefaultSchemeControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_new_default_reaches_classes_without_their_own_formula(): void
    {
        $this->defaultScheme();
        $own = AssessmentScheme::factory()->withSlots(['ca1' => [30, 30], 'exam' => [70, 70]])->create();
        $newDefault = AssessmentScheme::factory()->withSlots(['ca1' => [40, 40], 'exam' => [60, 60]])->create();
        $followsDefault = SchoolClass::factory()->create();
        $hasOwn = SchoolClass::factory()->create(['assessment_scheme_id' => $own->id]);
        $this->activateTerm();

        $this->actingAs($this->admin())
            ->put(route('admin.schemes.default', $newDefault), ['apply_to_active' => '1'])
            ->assertRedirect(route('admin.schemes.index'));

        $this->assertSame($newDefault->id, config('school.default_scheme_id'));
        $this->assertTrue($newDefault->fresh()->isDefault());
        $this->assertSame($newDefault->components, app(CurrentTerm::class)->classTermFor($followsDefault)->scheme);
        $this->assertSame($own->components, app(CurrentTerm::class)->classTermFor($hasOwn)->scheme);
    }
}
