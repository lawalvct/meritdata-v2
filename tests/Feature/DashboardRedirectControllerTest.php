<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardRedirectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{Role, string}>
     */
    public static function homes(): array
    {
        return [
            'director' => [Role::Director, 'admin.dashboard'],
            'admin' => [Role::Admin, 'admin.dashboard'],
            'staff' => [Role::Staff, 'staff.dashboard'],
            'student' => [Role::Student, 'portal.dashboard'],
            'parent' => [Role::Parent, 'portal.dashboard'],
        ];
    }

    #[DataProvider('homes')]
    public function test_each_role_lands_on_its_own_home_screen(Role $role, string $home): void
    {
        $user = User::factory()->role($role)->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route($home));

        $this->actingAs($user)->get(route($home))->assertOk();
    }

    public function test_parent_home_is_titled_my_children(): void
    {
        $this->actingAs(User::factory()->parent()->create())
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('No children linked yet');
    }
}
