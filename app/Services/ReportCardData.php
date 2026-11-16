<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\CommentBank;
use App\Models\Score;
use App\Models\Term;
use App\Models\TermResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds everything a report card shows from a TermResult (REBUILD_PLAN §6.2, §8.4). Nothing is
 * hard-coded: session, term, class-at-the-time, school name, head, signatures and the formula
 * columns all come from stored rows. Class-wide data is loaded once, so a whole class is a handful
 * of queries.
 */
class ReportCardData
{
    public function __construct(private ImageStore $images) {}

    /**
     * @return array<string, mixed>
     */
    public function forResult(TermResult $result): array
    {
        $classTerm = $this->classTerm($result);

        return $this->forClassTerm($classTerm, [$result->student_id])[$result->student_id];
    }

    /**
     * Cards for every student in a class for a term, alphabetical, keyed by student id.
     *
     * @param  list<int>|null  $studentIds
     * @return array<int, array<string, mixed>>
     */
    public function forClassTerm(ClassTerm $classTerm, ?array $studentIds = null): array
    {
        $classTerm->loadMissing(['term.academicSession', 'schoolClass.section', 'schoolClass.nextClass', 'classTeacher.staff']);
        $term = $classTerm->term;
        $class = $classTerm->schoolClass;
        $section = $class->section;
        $formula = $classTerm->formula();
        $components = $formula->components();
        $third = $term->term === 3;

        $results = TermResult::query()->with('student')->where('term_id', $term->id)->where('school_class_id', $class->id)
            ->when($studentIds, fn ($query) => $query->whereIn('student_id', $studentIds))->get()
            ->sortBy(fn (TermResult $r): string => $r->student->last_name.$r->student->first_name)->values();

        $ids = $results->pluck('student_id');
        $classSubjects = ClassSubject::query()->with('subject')->where('school_class_id', $class->id)->orderBy('sort_order')->get();
        $registered = DB::table('student_subject')->where('academic_session_id', $term->academic_session_id)
            ->whereIn('student_id', $ids)->get()->groupBy('student_id')->map(fn (Collection $rows): array => $rows->pluck('subject_id')->all());

        $scores = Score::query()->where('term_id', $term->id)->where('school_class_id', $class->id)->whereIn('student_id', $ids)->get()->groupBy('student_id');

        $stats = Score::query()->where('term_id', $term->id)->where('school_class_id', $class->id)->whereNotNull('total')
            ->selectRaw('subject_id, avg(total) as average, max(total) as highest, min(total) as lowest')->groupBy('subject_id')->get()->keyBy('subject_id');

        $earlier = $third ? $this->earlierTotals($term, $ids) : collect();
        $weights = $class->effectiveScheme()?->term_weights ?? [];
        $earlierTerms = $third ? Term::query()->where('academic_session_id', $term->academic_session_id)->whereIn('term', [1, 2])->get()->keyBy('term') : collect();

        $grades = GradeScale::forSection($section->id);
        $bank = CommentBank::query()->orderByDesc('min_avg')->get();
        $remarkFor = fn (float $average, string $field): ?string => $bank->first(fn (CommentBank $row): bool => $average >= $row->min_avg && $average <= $row->max_avg)?->{$field};

        $teacher = $classTerm->classTeacher;
        $shared = [
            'school' => config('school'),
            'logo' => $this->logo(),
            'stamp' => $this->images->dataUri(config('school.stamp')),
            'headSignature' => $this->images->dataUri($section->head_signature_path),
            'teacherName' => $teacher ? trim(($teacher->staff?->title ? $teacher->staff->title.' ' : '').$teacher->name) : null,
            'teacherSignature' => $this->images->dataUri($teacher?->staff?->signature_path),
            'section' => $section,
            'class' => $class,
            'term' => $term,
            'session' => $term->academicSession,
            'components' => $components,
            'third' => $third,
            'gradeKey' => $grades->bands(),
            'showPosition' => (bool) config('school.show_position'),
            'passMark' => (float) config('school.promotion_pass_mark'),
        ];

        $cards = [];

        foreach ($results as $result) {
            $student = $result->student;
            $own = ($scores->get($student->id) ?? collect())->keyBy('subject_id');
            $applicable = $classSubjects->filter(fn (ClassSubject $cs): bool => ! $cs->is_elective || in_array($cs->subject_id, $registered->get($student->id, []), true));

            $rows = $applicable->map(function (ClassSubject $cs) use ($own, $stats, $earlier, $earlierTerms, $weights, $formula, $components, $grades, $student): ?array {
                $score = $own->get($cs->subject_id);

                if (! $score || $score->total === null) {
                    return null;
                }

                $absent = $score->absent ?? [];
                $totals = ['third' => $score->total];
                $numerator = ($weights[3] ?? 1) * $score->total;
                $denominator = (float) ($weights[3] ?? 1);

                foreach ([1, 2] as $number) {
                    $past = $earlier->get($student->id.'-'.$cs->subject_id.'-'.($earlierTerms->get($number)?->id));
                    $totals[$number] = $past;

                    if ($past !== null) {
                        $weight = (float) ($weights[$number] ?? 1);
                        $numerator += $weight * $past;
                        $denominator += $weight;
                    }
                }

                $grade = $grades->lookup($score->total);

                return [
                    'subject' => $cs->subject->name,
                    'cells' => collect($components)->map(fn (array $c): array => [
                        'absent' => in_array($c['key'], $absent, true),
                        'value' => $formula->weighted($c['key'], $score->{$c['key']}),
                    ])->all(),
                    'total' => (float) $score->total,
                    'first' => $totals[1] ?? null,
                    'second' => $totals[2] ?? null,
                    'cumulative' => round($numerator / $denominator, 1),
                    'average' => round((float) ($stats->get($cs->subject_id)?->average ?? 0), 1),
                    'highest' => (float) ($stats->get($cs->subject_id)?->highest ?? 0),
                    'lowest' => (float) ($stats->get($cs->subject_id)?->lowest ?? 0),
                    'position' => $score->position,
                    'grade' => $grade?->grade,
                    'remark' => $grade?->remark,
                ];
            })->filter()->values()->all();

            $average = (float) $result->average;
            $summary = [
                'total' => (float) $result->total,
                'average' => $average,
                'counted' => $result->subjects_counted,
                'position' => $result->position,
                'classSize' => $result->class_size,
                'cumulative' => $result->cumulative_average !== null ? (float) $result->cumulative_average : null,
                'provisional' => $result->is_provisional,
                'present' => $result->times_present,
            ];

            $status = null;

            if ($third && $summary['cumulative'] !== null) {
                $status = $summary['cumulative'] >= $shared['passMark']
                    ? ($class->nextClass ? 'Promoted to '.$class->nextClass->name : 'Graduating')
                    : 'Advised to repeat '.$class->name;
            }

            $cards[$student->id] = [
                ...$shared,
                'result' => $result,
                'student' => $student,
                'photo' => $this->images->dataUri($student->photo_path),
                'age' => $student->date_of_birth?->diffInYears($term->ends_on ?? now()),
                'rows' => $rows,
                'summary' => $summary,
                'status' => $status,
                'teacherRemark' => $result->teacher_remark ?? ($summary['counted'] ? $remarkFor($average, 'teacher_comment') : null),
                'headRemark' => $result->head_remark ?? ($summary['counted'] ? $remarkFor($average, 'head_comment') : null),
            ];
        }

        return $cards;
    }

    private function classTerm(TermResult $result): ClassTerm
    {
        return ClassTerm::query()->where('term_id', $result->term_id)->where('school_class_id', $result->school_class_id)->firstOrFail();
    }

    /**
     * 1st and 2nd term totals of the same session, keyed "student-subject-term id".
     *
     * @param  Collection<int, int>  $studentIds
     * @return Collection<string, float>
     */
    private function earlierTotals(Term $third, Collection $studentIds): Collection
    {
        $termIds = Term::query()->where('academic_session_id', $third->academic_session_id)->whereIn('term', [1, 2])->pluck('id');

        return Score::query()->whereIn('term_id', $termIds)->whereIn('student_id', $studentIds)->whereNotNull('total')->get()
            ->mapWithKeys(fn (Score $score): array => [$score->student_id.'-'.$score->subject_id.'-'.$score->term_id => (float) $score->total]);
    }

    private function logo(): ?string
    {
        $path = public_path(config('school.logo'));

        return is_file($path) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path)) : null;
    }
}
