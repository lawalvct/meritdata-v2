<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The active session and term (REBUILD_PLAN §6.2). Every screen defaults to it; nothing in
 * code refers to a session or term by id. Registered as a per-request (scoped) singleton.
 */
class CurrentTerm
{
    private ?Term $term = null;

    private bool $loaded = false;

    public function term(): ?Term
    {
        if (! $this->loaded) {
            $id = config('school.active_term_id');
            $this->term = $id ? Term::with('academicSession')->find($id) : null;
            $this->loaded = true;
        }

        return $this->term;
    }

    public function session(): ?AcademicSession
    {
        return $this->term()?->academicSession;
    }

    public function exists(): bool
    {
        return $this->term() !== null;
    }

    /**
     * Make a term the active one and give every active class its copy of the formula for it.
     */
    public function activate(Term $term): void
    {
        DB::transaction(function () use ($term): void {
            Setting::put([
                'active_session_id' => $term->academic_session_id,
                'active_term_id' => $term->id,
            ]);

            SchoolClass::query()->active()->with('scheme')->get()
                ->each(fn (SchoolClass $class) => $this->classTermFor($class, $term));
        });

        $this->term = $term->load('academicSession');
        $this->loaded = true;
    }

    /**
     * A class's row for a term (default: the active term). A missing row is created with a copy
     * of the class's current formula and class teacher.
     */
    public function classTermFor(SchoolClass $class, ?Term $term = null): ?ClassTerm
    {
        $term ??= $this->term();

        if ($term === null) {
            return null;
        }

        $attributes = ['term_id' => $term->id, 'school_class_id' => $class->id];

        return ClassTerm::query()->where($attributes)->first() ?? DB::transaction(function () use ($attributes, $class): ClassTerm {
            $teacherId = $class->class_teacher_id === null
                ? null
                : User::query()->whereKey($class->class_teacher_id)->lockForUpdate()->value('id');

            return ClassTerm::query()->firstOrCreate($attributes, [
                'scheme' => $class->effectiveScheme()?->components ?? [],
                'class_teacher_id' => $teacherId,
            ]);
        });
    }

    /**
     * Re-copy the current formula into the ACTIVE term for these classes, skipping locked ones.
     * Earlier terms keep their own copy, so past reports never change.
     *
     * Phase 5 adds the guard that refuses a formula whose "out of" is below scores already
     * entered, and recalculates totals after the copy changes.
     *
     * @param  Collection<int, SchoolClass>  $classes
     * @return int how many classes were updated
     */
    public function refreshSchemes(Collection $classes): int
    {
        if (! $this->exists()) {
            return 0;
        }

        $updated = 0;

        foreach ($classes as $class) {
            $classTerm = $this->classTermFor($class);
            $scheme = $class->effectiveScheme()?->components ?? [];

            if ($classTerm->scores_locked || $classTerm->scheme === $scheme) {
                continue;
            }

            $classTerm->update(['scheme' => $scheme]);
            $updated++;
        }

        return $updated;
    }
}
