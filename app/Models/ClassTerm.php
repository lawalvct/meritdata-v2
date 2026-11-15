<?php

namespace App\Models;

use App\Services\ScoreFormula;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A class in one term: its copy of the formula and class teacher, plus the visibility and lock switches.
 */
#[Fillable(['term_id', 'school_class_id', 'scheme', 'class_teacher_id', 'results_visible', 'scores_locked', 'computed_at'])]
class ClassTerm extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheme' => 'array',
            'results_visible' => 'boolean',
            'scores_locked' => 'boolean',
            'computed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id');
    }

    public function formula(): ScoreFormula
    {
        return new ScoreFormula($this->scheme ?? []);
    }
}
