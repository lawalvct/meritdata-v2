<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureUserIsActiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_deactivated_while_signed_in_is_signed_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['is_active' => false]);

        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'Your account has been deactivated. Please contact the school office.']);

        $this->assertGuest();
    }
}
