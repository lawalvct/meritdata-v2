<?php

namespace Tests\Feature\Admin;

use App\Models\AssessmentScheme;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\CurrentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class SchemeControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    /**
     * @param  array<string, array{0: string, 1: int|float, 2: int|float}>  $slots  slot => [label, out of, weight]
     * @return array<string, mixed>
     */
    private function payload(string $name, array $slots): array
    {
        return [
            'name' => $name,
            'components' => collect(['ca1', 'ca2', 'ca3', 'exam'])->mapWithKeys(fn (string $key): array => [$key => [
                'label' => $slots[$key][0] ?? '',
                'max' => $slots[$key][1] ?? 0,
                'weight' => $slots[$key][2] ?? 0,
            ]])->all(),
            'term_weights' => ['1' => 1, '2' => 1, '3' => 2],
        ];
    }

    public function test_staff_cannot_manage_formulas(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.schemes.index'))
            ->assertForbidden();
    }

    public function test_formula_list_and_form_render(): void
    {
        $scheme = $this->defaultScheme();

        $this->actingAs($this->admin())->get(route('admin.schemes.index'))
            ->assertOk()
            ->assertSee('School default');

        $this->actingAs($this->admin())->get(route('admin.schemes.edit', $scheme))->assertOk();
    }

    public function test_formula_whose_weights_do_not_add_up_to_100_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.schemes.store'), $this->payload('Bad', ['ca1' => ['CA', 30, 30], 'exam' => ['Exam', 60, 60]]))
            ->assertSessionHasErrors(['components' => 'The weights must add up to 100% (they add up to 90%).']);

        $this->assertDatabaseMissing('assessment_schemes', ['name' => 'Bad']);
    }

    public function test_valid_formula_is_saved_with_all_four_slots(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.schemes.store'), $this->payload('Nursery 40/60', ['ca1' => ['Test', 40, 40], 'exam' => ['Exam', 100, 60]]))
            ->assertRedirect(route('admin.schemes.index'));

        $scheme = AssessmentScheme::query()->where('name', 'Nursery 40/60')->firstOrFail();
        $this->assertSame(['ca1', 'ca2', 'ca3', 'exam'], array_column($scheme->components, 'key'));
        $this->assertSame(['key' => 'exam', 'label' => 'Exam', 'max' => 100, 'weight' => 60], $scheme->components[3]);
        $this->assertSame(['1' => 1, '2' => 1, '3' => 2], $scheme->term_weights);
    }

    public function test_editing_a_formula_updates_the_active_term_but_not_past_terms_or_locked_classes(): void
    {
        $scheme = $this->defaultScheme();
        $open = SchoolClass::factory()->create();
        $locked = SchoolClass::factory()->create();
        $session = $this->academicSession();
        $pastTerm = $this->activateTerm(1, $session);
        $activeTerm = $this->activateTerm(2, $session);
        ClassTerm::query()->where(['term_id' => $activeTerm->id, 'school_class_id' => $locked->id])->update(['scores_locked' => true]);
        $original = $scheme->components;

        $this->actingAs($this->admin())
            ->put(route('admin.schemes.update', $scheme), [
                ...$this->payload('Default formula', ['ca1' => ['CA', 40, 40], 'exam' => ['Exam', 60, 60]]),
                'apply_to_active' => '1',
            ])
            ->assertRedirect(route('admin.schemes.index'))
            ->assertSessionHas('status', 'Default formula saved. 1 class now uses it this term.');

        $copy = fn (int $termId, SchoolClass $class) => ClassTerm::query()->where(['term_id' => $termId, 'school_class_id' => $class->id])->value('scheme');

        $this->assertSame($scheme->fresh()->components, $copy($activeTerm->id, $open));
        $this->assertSame($original, $copy($activeTerm->id, $locked));
        $this->assertSame($original, $copy($pastTerm->id, $open));
    }

    public function test_editing_without_applying_leaves_the_active_term_copy_alone(): void
    {
        $scheme = $this->defaultScheme();
        $class = SchoolClass::factory()->create();
        $this->activateTerm();
        $original = $scheme->components;

        $this->actingAs($this->admin())
            ->put(route('admin.schemes.update', $scheme), [
                ...$this->payload('Default formula', ['ca1' => ['CA', 40, 40], 'exam' => ['Exam', 60, 60]]),
                'apply_to_active' => '0',
            ]);

        $this->assertSame($original, app(CurrentTerm::class)->classTermFor($class)->fresh()->scheme);
    }

    public function test_formula_in_use_cannot_be_deleted(): void
    {
        $default = $this->defaultScheme();
        $override = AssessmentScheme::factory()->create();
        SchoolClass::factory()->create(['assessment_scheme_id' => $override->id]);
        $unused = AssessmentScheme::factory()->create();

        $this->actingAs($this->admin())->delete(route('admin.schemes.destroy', $default))->assertSessionHas('error');
        $this->actingAs($this->admin())->delete(route('admin.schemes.destroy', $override))->assertSessionHas('error');
        $this->actingAs($this->admin())->delete(route('admin.schemes.destroy', $unused))->assertRedirect(route('admin.schemes.index'));

        $this->assertModelExists($default);
        $this->assertModelExists($override);
        $this->assertModelMissing($unused);
    }
}
