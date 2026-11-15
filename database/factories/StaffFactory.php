<?php

namespace Database\Factories;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'staff_no' => 'STF/'.fake()->unique()->numerify('####'),
            'title' => fake()->randomElement(['Mr', 'Mrs', 'Miss']),
            'gender' => fake()->randomElement(['male', 'female']),
        ];
    }
}
