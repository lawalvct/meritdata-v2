<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_new_session_is_created_with_three_terms(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.sessions.store'), [
                'name' => '2027/2028',
                'starts_on' => '2027-09-13',
                'ends_on' => '2028-07-21',
                'terms' => [
                    1 => ['starts_on' => '2027-09-13', 'ends_on' => '2027-12-17', 'next_term_begins_on' => '2028-01-10', 'days_opened' => 64],
                    2 => ['starts_on' => '', 'ends_on' => ''],
                    3 => [],
                ],
            ])
            ->assertRedirect(route('admin.sessions.index'))
            ->assertSessionHas('status', '2027/2028 created with three terms.');

        $session = AcademicSession::query()->where('name', '2027/2028')->firstOrFail();
        $this->assertSame([1, 2, 3], $session->terms->pluck('term')->all());
        $this->assertSame('2027-12-17', $session->terms[0]->ends_on->toDateString());
        $this->assertSame(64, $session->terms[0]->days_opened);
        $this->assertNull(config('school.active_term_id'));
    }

    public function test_creating_with_activate_makes_its_first_term_active(): void
    {
        $this->defaultScheme();

        $this->actingAs($this->admin())
            ->post(route('admin.sessions.store'), ['name' => '2027/2028', 'terms' => [1 => [], 2 => [], 3 => []], 'activate' => '1'])
            ->assertSessionHas('status', '2027/2028 created and its 1st Term is now active.');

        $firstTerm = AcademicSession::query()->where('name', '2027/2028')->firstOrFail()->terms->firstWhere('term', 1);
        $this->assertSame($firstTerm->id, config('school.active_term_id'));
    }

    public function test_session_name_must_be_two_years(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.sessions.store'), ['name' => '2027-28', 'terms' => [1 => [], 2 => [], 3 => []]])
            ->assertSessionHasErrors(['name' => 'Write the session as two years, e.g. 2026/2027.']);
    }

    public function test_term_cannot_end_before_it_starts(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.sessions.store'), [
                'name' => '2027/2028',
                'terms' => [1 => ['starts_on' => '2027-12-01', 'ends_on' => '2027-09-01'], 2 => [], 3 => []],
            ])
            ->assertSessionHasErrors(['terms.1.ends_on' => 'A term cannot end before it starts.']);
    }

    public function test_editing_updates_term_dates(): void
    {
        $session = $this->academicSession('2026/2027');

        $this->actingAs($this->admin())
            ->put(route('admin.sessions.update', $session), [
                'name' => '2026/2027',
                'terms' => [1 => [], 2 => ['days_opened' => 58, 'next_term_begins_on' => '2027-04-26'], 3 => []],
            ])
            ->assertRedirect(route('admin.sessions.index'));

        $second = $session->terms()->where('term', 2)->first();
        $this->assertSame(58, $second->days_opened);
        $this->assertSame('2027-04-26', $second->next_term_begins_on->toDateString());
    }

    public function test_session_pages_render(): void
    {
        $session = $this->academicSession();

        $this->actingAs($this->admin())->get(route('admin.sessions.index'))->assertOk()->assertSee('2026/2027');
        $this->actingAs($this->admin())->get(route('admin.sessions.create'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.sessions.edit', $session))->assertOk();
    }
}
