<?php

namespace Database\Seeders;

use App\Models\Grade;
use Illuminate\Database\Seeder;

/**
 * The school-wide grading scale from the current report card (REBUILD_PLAN §6.4).
 */
class GradeSeeder extends Seeder
{
    public function run(): void
    {
        if (Grade::query()->whereNull('section_id')->exists()) {
            return;
        }

        $scale = [
            [90, 100, 'AA', 'Distinction'],
            [75, 89, 'A', 'Excellent'],
            [65, 74, 'B1', 'Very Good'],
            [60, 64, 'B2', 'Good'],
            [50, 59, 'C', 'Credit'],
            [40, 49, 'P', 'Pass'],
            [0, 39, 'F', 'Fail'],
        ];

        foreach ($scale as [$min, $max, $grade, $remark]) {
            Grade::query()->create([
                'section_id' => null,
                'min_score' => $min,
                'max_score' => $max,
                'grade' => $grade,
                'remark' => $remark,
            ]);
        }
    }
}
