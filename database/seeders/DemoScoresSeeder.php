<?php

namespace Database\Seeders;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\CurrentTerm;
use App\Services\ScoreSheet;
use Illuminate\Database\Seeder;

/**
 * Local demo scores for JSS 1's core subjects in the active term, so the results screens and report
 * cards have something to show. Values are deterministic; a few ABS and blanks keep it realistic.
 */
class DemoScoresSeeder extends Seeder
{
    public function run(CurrentTerm $currentTerm, ScoreSheet $sheet): void
    {
        $class = SchoolClass::query()->where('name', 'JSS 1')->first();
        $admin = User::query()->where('username', 'admin')->first();

        if (! $class || ! $admin || ! $currentTerm->exists()) {
            return;
        }

        $classTerm = $currentTerm->classTermFor($class)->load('term');
        $subjects = ClassSubject::query()->where('school_class_id', $class->id)->where('is_elective', false)->orderBy('sort_order')->take(8)->get();

        foreach ($subjects as $index => $subject) {
            $students = $sheet->students($subject, $classTerm);
            $rows = [];

            foreach ($students->values() as $position => $student) {
                $seed = ($student->id * 7 + $subject->id * 13 + $index * 5) % 100;
                $rows[$student->id] = [
                    'ca1' => (string) (8 + $seed % 12),
                    'ca2' => (string) (7 + ($seed * 3) % 13),
                    'exam' => ($position === 1 && $index === 2) ? 'ABS' : (string) (20 + ($seed * 5) % 40),
                ];
            }

            $sheet->save($subject, $classTerm, $rows, $admin);
        }
    }
}
