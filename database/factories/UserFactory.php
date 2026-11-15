<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state: an active staff member who has already set their own password.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => 'STF/'.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('080########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Staff,
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(fn (array $attributes): array => ['role' => $role]);
    }

    public function director(): static
    {
        return $this->role(Role::Director);
    }

    public function admin(): static
    {
        return $this->role(Role::Admin);
    }

    public function staff(): static
    {
        return $this->role(Role::Staff);
    }

    /**
     * A student: logs in with their admission number and usually has no email.
     */
    public function student(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::Student,
            'username' => 'MSDL/'.now()->year.'/'.fake()->unique()->numerify('####'),
            'email' => null,
            'phone' => null,
        ]);
    }

    /**
     * A parent: logs in with their phone number, which is also their username.
     */
    public function parent(): static
    {
        return $this->state(function (array $attributes): array {
            $phone = fake()->unique()->numerify('070########');

            return [
                'role' => Role::Parent,
                'username' => $phone,
                'phone' => $phone,
                'email' => null,
            ];
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => ['must_change_password' => true]);
    }
}
