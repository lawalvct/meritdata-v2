<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\Score;
use App\Models\Term;
use App\Models\TermResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Recalculates one class for one term (REBUILD_PLAN §6.4): term total, average, subjects counted,
 * class and subject positions, the provisional flag and, in 3rd term, the cumulative average.
 * Runs after every score save; a class of 40 × 15 subjects is fast enough to do synchronously.
 */
class ResultCompiler
{
    public function compile(ClassTerm $classTerm): void
    {
        $classTerm->loadMissing(['term', 'schoolClass']);
        $term = $classTerm->term;
        $class = $classTerm->schoolClass;

        DB::transaction(function () use ($classTerm, $term, $class): void {
            $studentIds = Enrollment::query()
                ->where('academic_session_id', $term->academic_session_id)
                ->where('school_class_id', $class->id)
                // Students who later graduated still have results for the terms they were in; only withdrawn ones are left out.
                ->whereHas('student', fn ($query) => $query->whereIn('status', ['active', 'graduated']))
                ->pluck('student_id');

            // A student who changed class mid-session is enrolled in the last class only, but their results for
            // an earlier term belong to the earlier class. Include them there, and leave them out of the
            // enrolment class for that term, so two compiles never fight over the same term result.
            $scoredHere = Score::query()->where('term_id', $term->id)->where('school_class_id', $class->id)->pluck('student_id');
            $scoredElsewhere = Score::query()->where('term_id', $term->id)->where('school_class_id', '!=', $class->id)
                ->whereIn('student_id', $studentIds)->pluck('student_id');

            $studentIds = $studentIds
                ->reject(fn (int $id): bool => $scoredElsewhere->contains($id) && ! $scoredHere->contains($id))
                ->merge($scoredHere)->unique()->values();

            $subjects = ClassSubject::query()->where('school_class_id', $class->id)->get();
            $coreIds = $subjects->where('is_elective', false)->pluck('subject_id')->all();
            $electiveIds = $subjects->where('is_elective', true)->pluck('subject_id')->all();

            $registered = $electiveIds === [] ? collect() : DB::table('student_subject')
                ->where('academic_session_id', $term->academic_session_id)
                ->whereIn('student_id', $studentIds)->whereIn('subject_id', $electiveIds)
                ->get()->groupBy('student_id')->map(fn (Collection $rows): array => $rows->pluck('subject_id')->all());

            $scores = Score::query()->where('term_id', $term->id)->where('school_class_id', $class->id)
                ->whereIn('student_id', $studentIds)->get()->groupBy('student_id');

            $slots = array_column($classTerm->formula()->components(), 'key');
            $cumulative = $term->term === 3 ? $this->cumulative($term, $class->effectiveScheme()?->term_weights ?? [], $studentIds, $scores) : [];

            $stats = [];

            foreach ($studentIds as $studentId) {
                $applicable = array_merge($coreIds, $registered->get($studentId, []));
                $own = ($scores->get($studentId) ?? collect())->whereIn('subject_id', $applicable);
                $counted = $own->whereNotNull('total');

                $stats[$studentId] = [
                    'subjects_counted' => $counted->count(),
                    'total' => round($counted->sum('total'), 2),
                    'average' => $counted->isEmpty() ? 0 : round($counted->avg('total'), 2),
                    'is_provisional' => $counted->count() < count($applicable)
                        || $counted->contains(fn (Score $score): bool => collect($slots)->contains(
                            fn (string $slot): bool => $score->{$slot} === null && ! in_array($slot, $score->absent ?? [], true))),
                    'cumulative_average' => $cumulative[$studentId] ?? null,
                ];
            }

            $ranked = collect($stats)->filter(fn (array $row): bool => $row['subjects_counted'] > 0)->map(fn (array $row): float => $row['average']);
            $classSize = $studentIds->count();

            foreach ($stats as $studentId => $row) {
                TermResult::query()->updateOrCreate(
                    ['term_id' => $term->id, 'student_id' => $studentId],
                    [...$row, 'school_class_id' => $class->id, 'class_size' => $classSize, 'position' => $ranked->has($studentId) ? self::position($ranked, $studentId) : null],
                );
            }

            $this->subjectPositions($term, $class->id, $studentIds);

            $classTerm->forceFill(['computed_at' => now()])->save();
        });
    }

    /**
     * Compile every class that has a row for the term.
     */
    public function compileTerm(Term $term, ?int $classId = null): int
    {
        $classTerms = ClassTerm::query()->where('term_id', $term->id)
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))->get();

        $classTerms->each(fn (ClassTerm $classTerm) => $this->compile($classTerm));

        return $classTerms->count();
    }

    /**
     * Competition ranking: ties share a position (1, 2, 2, 4).
     *
     * @param  Collection<int|string, float>  $values
     */
    public static function position(Collection $values, int|string $key): int
    {
        return 1 + $values->filter(fn (float $value): bool => $value > $values->get($key))->count();
    }

    /**
     * 3rd-term cumulative average per student (REBUILD_PLAN §6.4): for each subject counted in the 3rd
     * term, the weighted mean of that subject's totals in the terms that exist (weights re-balanced
     * when a term is missing); the overall figure is the mean of those per-subject values.
     * Earlier terms are found by term number within the same session, never by id.
     *
     * @param  array<int|string, mixed>  $weights
     * @param  Collection<int, int>  $studentIds
     * @param  Collection<int, Collection<int, Score>>  $thirdScores
     * @return array<int, float>
     */
    private function cumulative(Term $third, array $weights, Collection $studentIds, Collection $thirdScores): array
    {
        $earlier = Term::query()->where('academic_session_id', $third->academic_session_id)->whereIn('term', [1, 2])->get()->keyBy('id');
        $weight = fn (int $number): float => (float) ($weights[$number] ?? $weights[(string) $number] ?? 1);

        $past = Score::query()->whereIn('term_id', $earlier->keys())->whereIn('student_id', $studentIds)->whereNotNull('total')->get()
            ->groupBy('student_id');

        $result = [];

        foreach ($studentIds as $studentId) {
            $perSubject = [];

            foreach (($thirdScores->get($studentId) ?? collect())->whereNotNull('total') as $score) {
                $numerator = $weight(3) * $score->total;
                $denominator = $weight(3);

                foreach (($past->get($studentId) ?? collect())->where('subject_id', $score->subject_id) as $old) {
                    $w = $weight($earlier[$old->term_id]->term);
                    $numerator += $w * $old->total;
                    $denominator += $w;
                }

                $perSubject[] = $denominator > 0 ? $numerator / $denominator : $score->total;
            }

            if ($perSubject !== []) {
                $result[$studentId] = round(array_sum($perSubject) / count($perSubject), 2);
            }
        }

        return $result;
    }

    /**
     * @param  Collection<int, int>  $studentIds
     */
    private function subjectPositions(Term $term, int $classId, Collection $studentIds): void
    {
        Score::query()->where('term_id', $term->id)->where('school_class_id', $classId)->whereIn('student_id', $studentIds)->get()
            ->groupBy('subject_id')
            ->each(function (Collection $rows): void {
                $totals = $rows->whereNotNull('total')->pluck('total', 'id')->map(fn ($total): float => (float) $total);

                foreach ($rows as $score) {
                    $position = $totals->has($score->id) ? self::position($totals, $score->id) : null;

                    if ($score->position !== $position) {
                        $score->forceFill(['position' => $position])->saveQuietly();
                    }
                }
            });
    }
}
