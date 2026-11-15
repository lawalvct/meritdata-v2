<?php

namespace App\Models;

use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class such as "JSS 1A" (`class` is reserved in PHP). Each arm is its own row.
 */
#[Fillable(['section_id', 'name', 'level', 'next_class_id', 'class_teacher_id', 'assessment_scheme_id', 'is_active'])]
class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function nextClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'next_class_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id');
    }

    /**
     * The class's own formula override; null means it uses the school default.
     *
     * @return BelongsTo<AssessmentScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(AssessmentScheme::class, 'assessment_scheme_id');
    }

    /**
     * @return HasMany<ClassSubject, $this>
     */
    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<ClassTerm, $this>
     */
    public function classTerms(): HasMany
    {
        return $this->hasMany(ClassTerm::class);
    }

    /**
     * The formula this class uses now: its override, else the school default.
     */
    public function effectiveScheme(): ?AssessmentScheme
    {
        return $this->scheme ?? AssessmentScheme::default();
    }

    /**
     * @param  Builder<SchoolClass>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<SchoolClass>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('level')->orderBy('name');
    }
}
