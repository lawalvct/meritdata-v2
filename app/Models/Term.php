<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of a session's three terms. Code always reasons with `term` (1, 2, 3), never the id (§6.2).
 */
#[Fillable(['academic_session_id', 'term', 'starts_on', 'ends_on', 'next_term_begins_on', 'days_opened', 'results_visible'])]
class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'term' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'next_term_begins_on' => 'date',
            'days_opened' => 'integer',
            'results_visible' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AcademicSession, $this>
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * @return HasMany<ClassTerm, $this>
     */
    public function classTerms(): HasMany
    {
        return $this->hasMany(ClassTerm::class);
    }

    /**
     * "1st Term", "2nd Term", "3rd Term".
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->term) {
            1 => '1st Term',
            2 => '2nd Term',
            3 => '3rd Term',
            default => "Term {$this->term}",
        });
    }

    /**
     * "2026/2027 · 1st Term".
     *
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => $this->academicSession->name.' · '.$this->name);
    }

    public function isActive(): bool
    {
        return (int) config('school.active_term_id') === $this->id;
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->lt(today());
    }

    /**
     * The term that follows: the next term of the same session, else the 1st term of the next session.
     */
    public function next(): ?Term
    {
        if ($this->term < 3) {
            return static::query()
                ->where('academic_session_id', $this->academic_session_id)
                ->where('term', $this->term + 1)
                ->first();
        }

        $nextSession = AcademicSession::query()
            ->where('name', '>', $this->academicSession->name)
            ->orderBy('name')
            ->first();

        return $nextSession?->terms()->where('term', 1)->first();
    }
}
