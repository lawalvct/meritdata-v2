<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_prompts_to_set_an_active_term_when_there_is_none(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No active term yet.');
    }

    public function test_offers_to_switch_once_the_active_term_has_ended(): void
    {
        $session = $this->academicSession('2026/2027');
        $first = $this->activateTerm(1, $session);
        $first->update(['ends_on' => today()->subDay()]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertSee($first->name.' ended on '.today()->subDay()->format('j M').'.')
            ->assertSee('Switch to 2026/2027 · 2nd Term?');
    }

    public function test_third_term_end_offers_the_next_session(): void
    {
        $this->academicSession('2026/2027');
        $third = $this->activateTerm(3, AcademicSession::query()->where('name', '2026/2027')->first());
        $third->update(['ends_on' => today()->subDay()]);
        $this->academicSession('2027/2028');

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertSee('Switch to 2027/2028 · 1st Term?');
    }

    public function test_no_switch_banner_while_the_term_is_running(): void
    {
        $this->activateTerm()->update(['ends_on' => today()->addWeek()]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertDontSee('Switch to');
    }
}
