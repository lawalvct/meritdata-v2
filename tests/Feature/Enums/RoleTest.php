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

        // Enquiries have no routes until later phases.
        $this->assertSame(['admin.dashboard', 'admin.students.index', 'admin.results.index', 'admin.classes.index'], array_column($navigation['tabs'], 'route'));
        $this->assertSame(
            ['admin.staff.index', 'admin.subjects.index', 'staff.subjects.index', 'admin.sessions.index', 'admin.schemes.index', 'admin.promotion.index', 'admin.settings.edit', 'admin.enquiries.index'],
            array_column($navigation['more'], 'route'),
        );
        $this->assertTrue($navigation['hasMoreTab']);
    }

    public function test_only_administrators_get_a_more_tab(): void
    {
        $this->assertTrue(Role::Director->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Staff->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Student->navigation()['hasMoreTab']);
        $this->assertFalse(Role::Parent->navigation()['hasMoreTab']);
    }

    public function test_staff_bottom_tabs_follow_the_plan(): void
    {
        $this->assertSame(
            ['staff.dashboard', 'staff.subjects.index', 'staff.my-class.edit', 'profile.edit'],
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
