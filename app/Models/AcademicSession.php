<?php

namespace App\Models;

use Database\Factories\AcademicSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A school year such as "2026/2027", always with three terms.
 */
#[Fillable(['name', 'starts_on', 'ends_on'])]
class AcademicSession extends Model
{
    /** @use HasFactory<AcademicSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('term');
    }

    /**
     * Name for the next session, e.g. "2027/2028" after "2026/2027".
     */
    public static function suggestNextName(): string
    {
        $latest = static::query()->orderByDesc('name')->value('name');
        $startYear = $latest && preg_match('/^(\d{4})/', $latest, $match)
            ? (int) $match[1] + 1
            : (now()->month >= 8 ? now()->year : now()->year - 1);

        return $startYear.'/'.($startYear + 1);
    }
}
