<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A subject offered by a class, with its teacher. Score sheets are opened per ClassSubject (Phase 4).
 */
#[Fillable(['school_class_id', 'subject_id', 'teacher_id', 'is_elective', 'sort_order'])]
class ClassSubject extends Model
{
    protected $table = 'class_subject';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_elective' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
