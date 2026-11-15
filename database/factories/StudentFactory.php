<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $admissionNo = 'MSDL/2026/'.fake()->unique()->numerify('####');
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'user_id' => fn () => User::factory()->student()->create(['username' => $admissionNo, 'name' => "{$last} {$first}"])->id,
            'admission_no' => $admissionNo,
            'first_name' => $first,
            'last_name' => $last,
            'gender' => fake()->randomElement(['male', 'female']),
            'status' => 'active',
        ];
    }
}
