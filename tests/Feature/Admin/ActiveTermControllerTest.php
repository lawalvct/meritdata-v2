<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ActiveTermControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_switching_the_active_term_changes_it_everywhere(): void
    {
        $this->defaultScheme();
        $session = $this->academicSession('2026/2027');
        $this->activateTerm(1, $session);
        $second = $session->terms()->where('term', 2)->first();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('staff.dashboard'))->assertSee('2026/27 · 1st Term');

        $this->actingAs($this->admin())
            ->from(route('admin.sessions.index'))
            ->put(route('admin.active-term.update'), ['term_id' => $second->id])
            ->assertRedirect(route('admin.sessions.index'))
            ->assertSessionHas('status', '2026/2027 · 2nd Term is now the active term.');

        $this->assertSame($second->id, config('school.active_term_id'));
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertSee('2026/27 · 2nd Term');
    }

    public function test_staff_cannot_switch_the_active_term(): void
    {
        $term = $this->academicSession()->terms->first();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.active-term.update'), ['term_id' => $term->id])
            ->assertForbidden();
    }
}
