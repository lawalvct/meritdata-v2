<?php

namespace App\Models;

use App\Services\ScoreFormula;
use Database\Factories\AssessmentSchemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A score formula (REBUILD_PLAN §6.1). The global default is `config('school.default_scheme_id')`;
 * classes may override it with their own.
 */
#[Fillable(['name', 'components', 'term_weights'])]
class AssessmentScheme extends Model
{
    /** @use HasFactory<AssessmentSchemeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'components' => 'array',
            'term_weights' => 'array',
        ];
    }

    /**
     * Classes that chose this formula as their override.
     *
     * @return HasMany<SchoolClass, $this>
     */
    public function overridingClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /**
     * Classes whose formula this is: their override, or no override while this is the default.
     *
     * @return Builder<SchoolClass>
     */
    public function classesUsingIt(): Builder
    {
        return SchoolClass::query()->where(function (Builder $query): void {
            $query->where('assessment_scheme_id', $this->id)
                ->when($this->isDefault(), fn (Builder $query) => $query->orWhereNull('assessment_scheme_id'));
        });
    }

    public static function default(): ?self
    {
        return static::query()->find(config('school.default_scheme_id'))
            ?? static::query()->oldest('id')->first();
    }

    public function isDefault(): bool
    {
        return (int) config('school.default_scheme_id') === $this->id;
    }

    public function formula(): ScoreFormula
    {
        return new ScoreFormula($this->components ?? []);
    }

    /**
     * Short description such as "1st CA 20% · 2nd CA 20% · Exam 60%".
     */
    public function summary(): string
    {
        return collect($this->formula()->components())
            ->map(fn (array $component): string => $component['label'].' '.(float) $component['weight'].'%')
            ->implode(' · ');
    }
}
