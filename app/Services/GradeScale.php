<?php

namespace App\Services;

use App\Models\Grade;
use Illuminate\Support\Collection;

/**
 * A grading scale for one section: its own bands if it has any, else the school-wide ones.
 * A total gets the band with the highest "from" at or below it, so 89.5 is never left ungraded.
 */
class GradeScale
{
    /**
     * @param  Collection<int, Grade>  $bands  highest "from" first
     */
    public function __construct(private Collection $bands) {}

    public static function forSection(?int $sectionId): self
    {
        $own = $sectionId && Grade::query()->where('section_id', $sectionId)->exists();

        return new self(Grade::query()->where('section_id', $own ? $sectionId : null)->orderByDesc('min_score')->get());
    }

    public function lookup(?float $total): ?Grade
    {
        return $total === null ? null : $this->bands->first(fn (Grade $grade): bool => $total >= $grade->min_score);
    }

    /**
     * @return Collection<int, Grade>
     */
    public function bands(): Collection
    {
        return $this->bands;
    }
}
