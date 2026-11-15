<?php

namespace Database\Factories;

use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Nursery', 'Primary', 'Junior Secondary', 'Senior Secondary']).' '.fake()->unique()->randomNumber(3),
            'report_school_name' => 'MERIT DATALIGHT COLLEGE',
            'head_title' => 'Principal',
            'head_name' => fake()->name(),
            'sort_order' => 0,
        ];
    }
}
