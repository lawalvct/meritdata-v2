<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A grading band. A total gets the band with the highest `min_score` at or below it, so a total of
 * 89.5 on a 75–89 / 90–100 scale is an A, never ungraded.
 */
#[Fillable(['section_id', 'min_score', 'max_score', 'grade', 'remark'])]
class Grade extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_score' => 'float',
            'max_score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
