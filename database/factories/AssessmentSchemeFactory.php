<?php

namespace Database\Factories;

use App\Models\AssessmentScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentScheme>
 */
class AssessmentSchemeFactory extends Factory
{
    /**
     * The "Standard" formula: 1st CA /20 → 20%, 2nd CA /20 → 20%, Exam /60 → 60%.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Formula '.fake()->unique()->numerify('###'),
            'components' => self::components(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]),
            'term_weights' => ['1' => 1, '2' => 1, '3' => 1],
        ];
    }

    /**
     * A formula with the given slots, e.g. ['ca1' => [40, 40], 'exam' => [100, 60]] (out of, weight).
     *
     * @param  array<string, array{0: int|float, 1: int|float}>  $slots
     */
    public function withSlots(array $slots): static
    {
        return $this->state(fn (array $attributes): array => ['components' => self::components($slots)]);
    }

    /**
     * @param  array<string, array{0: int|float, 1: int|float}>  $slots
     * @return list<array{key: string, label: string, max: int|float, weight: int|float}>
     */
    public static function components(array $slots): array
    {
        $labels = ['ca1' => '1st CA', 'ca2' => '2nd CA', 'ca3' => '3rd CA', 'exam' => 'Exam'];

        return collect($labels)
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'max' => $slots[$key][0] ?? 0,
                'weight' => $slots[$key][1] ?? 0,
            ])
            ->values()
            ->all();
    }
}
