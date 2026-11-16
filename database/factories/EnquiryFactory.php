<?php

namespace Database\Factories;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'contact',
            'name' => fake()->name(),
            'phone' => fake()->numerify('080########'),
            'message' => fake()->sentence(),
        ];
    }

    public function admission(): static
    {
        return $this->state(fn (): array => ['type' => 'admission', 'child_name' => fake()->firstName(), 'class_sought' => 'JSS 1']);
    }

    public function handled(): static
    {
        return $this->state(fn (): array => ['handled_at' => now()]);
    }
}
