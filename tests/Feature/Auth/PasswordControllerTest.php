<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_on_temporary_password_is_sent_to_change_it_before_anything_else(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.edit'));

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Choose a new password');
    }

    public function test_forced_change_saves_new_password_without_asking_for_the_temporary_one(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->put(route('password.update'), [
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Your password has been changed.');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('new-secret', $user->password));
    }

    public function test_success_message_survives_the_hop_to_the_role_home_screen(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->put(route('password.update'), [
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertOk()
            ->assertSee('Your password has been changed.');
    }

    public function test_forced_change_rejects_reusing_the_temporary_password(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->put(route('password.update'), [
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', [
                'password' => 'Choose a password that is different from your current one.',
            ]);

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_change_from_profile_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'wrong',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertSessionHasErrorsIn('updatePassword', [
                'current_password' => 'The password is incorrect.',
            ]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_change_from_profile_saves_and_returns_to_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('new-secret', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_at_least_six_characters(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'password' => 'abc',
                'password_confirmation' => 'xyz',
            ]);

        $response->assertSessionHasErrorsIn('updatePassword', ['password' => 'The new password field confirmation does not match.']);
        $response->assertSessionHasErrorsIn('updatePassword', ['password' => 'The new password field must be at least 6 characters.']);
    }

    public function test_change_page_sends_users_without_a_temporary_password_to_their_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.edit'))
            ->assertRedirect(route('profile.edit'));
    }
}
