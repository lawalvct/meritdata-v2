<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Facades\Cache;

/**
 * Generates admission numbers like "MSDL/2026/0001": prefix from settings, admission year, and a
 * sequence that restarts each year. Numbers are never reused, even for deleted students.
 */
class AdmissionNumber
{
    public function next(?int $year = null): string
    {
        $year ??= now()->year;
        $prefix = config('school.admission_prefix');

        return Cache::lock('admission-number', 10)->block(5, function () use ($prefix, $year): string {
            $stem = "{$prefix}/{$year}/";

            $last = Student::withTrashed()
                ->where('admission_no', 'like', $stem.'%')
                ->pluck('admission_no')
                ->map(fn (string $number): int => (int) substr($number, strlen($stem)))
                ->max() ?? 0;

            return $stem.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
        });
    }
}
