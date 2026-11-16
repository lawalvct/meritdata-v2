<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TermResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * End-of-session promotion (REBUILD_PLAN §5.2). Creates the next session's enrollments and records
 * each student's outcome on the old one; it never overwrites a class, so history is kept.
 */
class PromotionService
{
    public const ACTIONS = ['promote', 'repeat', 'graduate', 'withdraw'];

    /**
     * Active students enrolled in the source session, with their end-of-session average and a suggested action.
     *
     * @return Collection<int, array{enrollment: Enrollment, average: float|null, suggestion: array{action: string, class_id: int|null}}>
     */
    public function candidates(AcademicSession $source): Collection
    {
        $enrollments = Enrollment::query()
            ->with(['student', 'schoolClass.nextClass'])
            ->where('academic_session_id', $source->id)
            ->whereHas('student', fn ($query) => $query->where('status', 'active'))
            ->get()
            ->sortBy(fn (Enrollment $e): string => sprintf('%03d', $e->schoolClass->level).$e->schoolClass->name.$e->student->last_name.$e->student->first_name)
            ->values();

        $averages = $this->averages($source, $enrollments->pluck('student_id'));

        return $enrollments->map(fn (Enrollment $enrollment): array => [
            'enrollment' => $enrollment,
            'average' => $averages[$enrollment->student_id] ?? null,
            'suggestion' => $this->suggest($enrollment, $averages[$enrollment->student_id] ?? null),
        ]);
    }

    /**
     * Cumulative average at or above the pass mark promotes (or graduates the last class); below it repeats.
     * A student with no results is promoted and flagged for review in the screen.
     *
     * @return array{action: string, class_id: int|null}
     */
    public function suggest(Enrollment $enrollment, ?float $average): array
    {
        $next = $enrollment->schoolClass->next_class_id;

        if ($average !== null && $average < (float) config('school.promotion_pass_mark')) {
            return ['action' => 'repeat', 'class_id' => $enrollment->school_class_id];
        }

        return $next ? ['action' => 'promote', 'class_id' => $next] : ['action' => 'graduate', 'class_id' => null];
    }

    /**
     * Apply the admin's decisions. Students whose outcome is already recorded are skipped, so a
     * double submit never promotes anyone twice. Elective registrations carry over where the new
     * class offers the same elective.
     *
     * @param  array<int|string, array{action: string, class_id?: int|string|null}>  $decisions  student id => decision
     * @return array{promote: int, repeat: int, graduate: int, withdraw: int, skipped: int}
     */
    public function apply(AcademicSession $source, AcademicSession $target, array $decisions): array
    {
        $counts = ['promote' => 0, 'repeat' => 0, 'graduate' => 0, 'withdraw' => 0, 'skipped' => 0];

        DB::transaction(function () use ($source, $target, $decisions, &$counts): void {
            $enrollments = Enrollment::query()->with('student.user')->where('academic_session_id', $source->id)
                ->whereIn('student_id', array_keys($decisions))->get()->keyBy('student_id');

            foreach ($decisions as $studentId => $decision) {
                $enrollment = $enrollments->get((int) $studentId);

                if (! $enrollment || $enrollment->outcome !== null) {
                    $counts['skipped']++;

                    continue;
                }

                $action = $decision['action'];
                $classId = match ($action) {
                    'promote' => (int) $decision['class_id'],
                    'repeat' => $enrollment->school_class_id,
                    default => null,
                };

                if ($classId) {
                    Enrollment::query()->updateOrCreate(
                        ['student_id' => $enrollment->student_id, 'academic_session_id' => $target->id],
                        ['school_class_id' => $classId, 'outcome' => null],
                    );
                    $this->carryElectives($enrollment->student, $source, $target, $classId);
                }

                $enrollment->update(['outcome' => match ($action) {
                    'promote' => 'promoted', 'repeat' => 'repeated', 'graduate' => 'graduated', 'withdraw' => 'withdrawn',
                }]);

                if ($action === 'graduate') {
                    $enrollment->student->update(['status' => 'graduated']);
                }

                if ($action === 'withdraw') {
                    $enrollment->student->update(['status' => 'withdrawn']);
                    $enrollment->student->user->update(['is_active' => false]);
                }

                $counts[$action]++;
            }
        });

        return $counts;
    }

    /**
     * Copy the student's elective registrations to the new session for electives the new class also offers.
     */
    private function carryElectives(Student $student, AcademicSession $source, AcademicSession $target, int $classId): void
    {
        $offered = DB::table('class_subject')->where('school_class_id', $classId)->where('is_elective', true)->pluck('subject_id');

        DB::table('student_subject')->where('student_id', $student->id)->where('academic_session_id', $source->id)
            ->whereIn('subject_id', $offered)->pluck('subject_id')
            ->each(fn (int $subjectId) => DB::table('student_subject')->updateOrInsert(
                ['student_id' => $student->id, 'subject_id' => $subjectId, 'academic_session_id' => $target->id],
                ['created_at' => now(), 'updated_at' => now()],
            ));
    }

    /**
     * End-of-session average per student: the 3rd-term cumulative average, else the latest term's average.
     *
     * @param  Collection<int, int>  $studentIds
     * @return array<int, float>
     */
    private function averages(AcademicSession $source, Collection $studentIds): array
    {
        $results = TermResult::query()
            ->whereIn('term_id', $source->terms()->pluck('id'))
            ->whereIn('student_id', $studentIds)
            ->where('subjects_counted', '>', 0)
            ->with('term')->get()
            ->groupBy('student_id');

        return $results->map(function (Collection $rows): float {
            $latest = $rows->sortByDesc(fn (TermResult $result): int => $result->term->term)->first();

            return (float) ($latest->cumulative_average ?? $latest->average);
        })->all();
    }
}
