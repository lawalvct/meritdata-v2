<?php

namespace Database\Seeders;

use App\Models\AssessmentScheme;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * The three starting score formulas (REBUILD_PLAN §6.1). "Standard" becomes the school default.
 */
class SchemeSeeder extends Seeder
{
    public function run(): void
    {
        $standard = $this->formula('Standard (20/20/60)', [
            'ca1' => ['1st CA', 20, 20],
            'ca2' => ['2nd CA', 20, 20],
            'exam' => ['Exam', 60, 60],
        ]);

        // Matches the old app's score validation; legacy terms are imported with this formula.
        $this->formula('CA 40 / Exam 60', [
            'ca1' => ['CA', 40, 40],
            'exam' => ['Exam', 60, 60],
        ]);

        // Matches the old report card header.
        $this->formula('CA 30 / Exam 70', [
            'ca1' => ['CA', 30, 30],
            'exam' => ['Exam', 70, 70],
        ]);

        if (! config('school.default_scheme_id')) {
            Setting::put(['default_scheme_id' => $standard->id]);
        }
    }

    /**
     * @param  array<string, array{0: string, 1: int, 2: int}>  $slots  label, out of, weight
     */
    private function formula(string $name, array $slots): AssessmentScheme
    {
        $components = collect(['ca1', 'ca2', 'ca3', 'exam'])
            ->map(fn (string $key): array => [
                'key' => $key,
                'label' => $slots[$key][0] ?? match ($key) {
                    'ca1' => '1st CA', 'ca2' => '2nd CA', 'ca3' => '3rd CA', default => 'Exam',
                },
                'max' => $slots[$key][1] ?? 0,
                'weight' => $slots[$key][2] ?? 0,
            ])
            ->all();

        return AssessmentScheme::query()->firstOrCreate(
            ['name' => $name],
            ['components' => $components, 'term_weights' => ['1' => 1, '2' => 1, '3' => 1]],
        );
    }
}
