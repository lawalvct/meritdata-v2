<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email, phone or admission no.');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function identifiers(): array
    {
        return [
            'email' => ['tolu@example.com'],
            'admission number' => ['MSDL/2026/0001'],
            'phone number' => ['08031234567'],
            'phone number with country code and spaces' => ['+234 803 123 4567'],
        ];
    }

    #[DataProvider('identifiers')]
    public function test_user_signs_in_with_any_identifier(string $identifier): void
    {
        $user = User::factory()->student()->create([
            'username' => 'MSDL/2026/0001',
            'email' => 'tolu@example.com',
            'phone' => '08031234567',
        ]);

        $this->post(route('login.store'), ['login' => $identifier, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_parent_signs_in_with_the_phone_number_used_as_username(): void
    {
        $parent = User::factory()->parent()->create(['username' => '07012345678', 'phone' => '07012345678']);

        $this->post(route('login.store'), ['login' => '0701 234 5678', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($parent);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['login' => $user->username, 'password' => 'not-the-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'These credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_empty_form_asks_for_both_fields(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'login' => 'Enter your email, phone number or admission number.',
                'password' => 'The password field is required.',
            ]);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['login' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_sixth_failed_attempt_is_locked_out(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['login' => $user->username, 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['login' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Too many login attempts. Please try again in 60 seconds.']);

        $this->assertGuest();
    }

    public function test_signed_in_user_is_sent_from_login_page_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_logout_signs_the_user_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'You have signed out.');

        $this->assertGuest();
    }
}
