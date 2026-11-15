<?php

namespace Tests\Feature\Enums;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_leaves_out_screens_whose_routes_do_not_exist_yet(): void
    {
        $navigation = Role::Admin->navigation();

        $this->assertSame(['admin.dashboard'], array_column($navigation['tabs'], 'route'));
        $this->assertSame([], $navigation['more']);
        $this->assertTrue($navigation['hasMoreTab']);
    }

    public function test_only_administrators_get_a_more_tab(): void
    {
        $this->assertTrue(Role::Director->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Staff->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Student->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Parent->navigation()['hasMoreTab']);
    }

    public function test_staff_home_shows_profile_as_a_bottom_tab(): void
    {
        $this->assertSame(
            ['staff.dashboard', 'profile.edit'],
            array_column(Role::Staff->navigation()['tabs'], 'route'),
        );
    }

    public function test_admin_shell_renders_the_more_sheet_and_student_shell_does_not(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('more-sheet-title', false);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('portal.dashboard'))
            ->assertDontSee('more-sheet-title', false);
    }
}
