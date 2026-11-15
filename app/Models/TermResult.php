<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['term_id', 'student_id', 'school_class_id', 'subjects_counted', 'total', 'average', 'position', 'class_size', 'cumulative_average', 'is_provisional', 'times_present', 'teacher_remark', 'head_remark'])]
class TermResult extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_provisional' => 'boolean'];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
