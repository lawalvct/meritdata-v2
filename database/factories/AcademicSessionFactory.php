<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<AcademicSession>
 */
class AcademicSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2000, 2090);

        return [
            'name' => $year.'/'.($year + 1),
            'starts_on' => Carbon::create($year, 9, 14),
            'ends_on' => Carbon::create($year + 1, 7, 23),
        ];
    }

    /**
     * Give the session its three terms.
     */
    public function withTerms(): static
    {
        return $this->afterCreating(function (AcademicSession $session): void {
            foreach ([1, 2, 3] as $number) {
                Term::factory()->for($session)->create(['term' => $number]);
            }
        });
    }
}
