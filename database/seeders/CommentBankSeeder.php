<?php

namespace Database\Seeders;

use App\Models\CommentBank;
use Illuminate\Database\Seeder;

/**
 * Starter remarks by average; the school edits them in Settings → Comment bank.
 */
class CommentBankSeeder extends Seeder
{
    public function run(): void
    {
        if (CommentBank::query()->exists()) {
            return;
        }

        $comments = [
            [75, 100, 'An excellent result. Keep up the hard work.', 'Outstanding performance. Well done.'],
            [65, 74.99, 'A very good result. Aim even higher next term.', 'Very good result. Keep it up.'],
            [50, 64.99, 'A good effort. More practice will lift these grades.', 'Good result, but there is room to improve.'],
            [40, 49.99, 'A fair result. Needs to work harder and ask questions in class.', 'Fair result. More effort is needed.'],
            [0, 39.99, 'Below expectation. Needs close attention and extra study at home.', 'Weak result. Parents should support closely next term.'],
        ];

        foreach ($comments as [$min, $max, $teacher, $head]) {
            CommentBank::query()->create([
                'min_avg' => $min,
                'max_avg' => $max,
                'teacher_comment' => $teacher,
                'head_comment' => $head,
            ]);
        }
    }
}
