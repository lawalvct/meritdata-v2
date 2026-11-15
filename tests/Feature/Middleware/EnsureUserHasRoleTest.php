<?php

namespace Tests\Feature\Middleware;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureUserHasRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{Role, string, int}>
     */
    public static function access(): array
    {
        return [
            'student kept out of admin' => [Role::Student, 'admin.dashboard', 403],
            'parent kept out of admin' => [Role::Parent, 'admin.dashboard', 403],
            'staff kept out of admin' => [Role::Staff, 'admin.dashboard', 403],
            'student kept out of staff area' => [Role::Student, 'staff.dashboard', 403],
            'staff kept out of student portal' => [Role::Staff, 'portal.dashboard', 403],
            'admin kept out of student portal' => [Role::Admin, 'portal.dashboard', 403],
            'director allowed into staff area' => [Role::Director, 'staff.dashboard', 200],
            'admin allowed into staff area' => [Role::Admin, 'staff.dashboard', 200],
        ];
    }

    #[DataProvider('access')]
    public function test_route_areas_admit_only_their_roles(Role $role, string $route, int $status): void
    {
        $this->actingAs(User::factory()->role($role)->create())
            ->get(route($route))
            ->assertStatus($status);
    }
}
