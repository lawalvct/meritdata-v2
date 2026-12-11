<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Score;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The score sheet for one class-subject in one term (REBUILD_PLAN §5.4, §6.3): who is on it,
 * how typed values are read (number, ABS or blank), validation against the class's formula copy,
 * and the single transactional save.
 */
class ScoreSheet
{
    public function __construct(private CurrentTerm $currentTerm, private ResultCompiler $compiler) {}

    /**
     * The user's class-subjects for the active term with entry progress, for the My Subjects cards.
     * With $all, include unassigned subjects and other teachers' subjects for administrators.
     *
     * @return \Illuminate\Support\Collection<int, array{classSubject: ClassSubject, locked: bool, entered: int, total: int}>
     */
    public function cardsFor(User $user, bool $all = false, ?int $classId = null)
    {
        $term = $this->currentTerm->term();

        if (! $term) {
            return collect();
        }

        $classTerms = [];

        return ClassSubject::query()
            ->with(['subject', 'schoolClass'])
            ->when(! ($all && $user->isAdministrator()), fn ($query) => $query->where('teacher_id', $user->id))
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->whereHas('schoolClass', fn ($query) => $query->where('is_active', true))
            ->get()
            ->sortBy(fn (ClassSubject $cs): string => sprintf('%03d', $cs->schoolClass->level).$cs->schoolClass->name.sprintf('%03d', $cs->sort_order))
            ->values()
            ->map(function (ClassSubject $classSubject) use ($term, &$classTerms): array {
                $classTerm = $classTerms[$classSubject->school_class_id] ??= $this->currentTerm
                    ->classTermFor($classSubject->schoolClass, $term)->setRelation('term', $term);

                return ['classSubject' => $classSubject, 'locked' => $classTerm->scores_locked, ...$this->progress($classSubject, $classTerm)];
            });
    }

    /**
     * Students on the sheet: active, enrolled in the class this session, and for an elective only
     * those registered for it.
     *
     * @return Collection<int, Student>
     */
    public function students(ClassSubject $classSubject, ClassTerm $classTerm): Collection
    {
        $sessionId = $classTerm->term->academic_session_id;

        return Student::query()
            ->where('status', 'active')
            ->whereHas('enrollments', fn ($query) => $query
                ->where('academic_session_id', $sessionId)
                ->where('school_class_id', $classSubject->school_class_id))
            ->when($classSubject->is_elective, fn ($query) => $query->whereIn('id', DB::table('student_subject')
                ->where('academic_session_id', $sessionId)
                ->where('subject_id', $classSubject->subject_id)
                ->select('student_id')))
            ->orderBy('last_name')->orderBy('first_name')
            ->get();
    }

    /**
     * Existing scores for the sheet keyed by student.
     *
     * @return \Illuminate\Support\Collection<int, Score>
     */
    public function scores(ClassSubject $classSubject, ClassTerm $classTerm)
    {
        return Score::query()
            ->where('term_id', $classTerm->term_id)
            ->where('subject_id', $classSubject->subject_id)
            ->where('school_class_id', $classSubject->school_class_id)
            ->get()
            ->keyBy('student_id');
    }

    /**
     * How many of the sheet's students have a score entered.
     *
     * @return array{entered: int, total: int}
     */
    public function progress(ClassSubject $classSubject, ClassTerm $classTerm): array
    {
        $students = $this->students($classSubject, $classTerm);

        return [
            'total' => $students->count(),
            'entered' => $this->scores($classSubject, $classTerm)->whereIn('student_id', $students->modelKeys())->whereNotNull('total')->count(),
        ];
    }

    /**
     * Read one typed value: a number within 0..max, "ABS" ("a" is enough), or blank.
     *
     * @return array{value: float|null, absent: bool, error: string|null}
     */
    public static function parse(mixed $raw, float $max): array
    {
        $text = trim((string) $raw);

        if ($text === '') {
            return ['value' => null, 'absent' => false, 'error' => null];
        }

        if (preg_match('/^a(bs(ent)?)?$/i', $text)) {
            return ['value' => null, 'absent' => true, 'error' => null];
        }

        $text = str_replace(',', '.', $text);

        if (! is_numeric($text)) {
            return ['value' => null, 'absent' => false, 'error' => 'Enter a number or ABS.'];
        }

        $number = (float) $text;

        if ($number < 0 || $number > $max) {
            return ['value' => null, 'absent' => false, 'error' => 'Must be between 0 and '.self::trim($max).'.'];
        }

        return ['value' => round($number, 2), 'absent' => false, 'error' => null];
    }

    /**
     * Validate and save typed values for the students on the sheet in one transaction.
     * A student whose boxes are all blank has no score (the subject is "not counted").
     *
     * @param  array<int|string, array<string, mixed>>  $input  student id => [slot => typed value]
     * @return int rows saved or cleared
     *
     * @throws ValidationException
     */
    public function save(ClassSubject $classSubject, ClassTerm $classTerm, array $input, User $by): int
    {
        $formula = $classTerm->formula();
        $components = $formula->components();
        $eligible = $this->students($classSubject, $classTerm)->modelKeys();

        $parsed = [];
        $errors = [];

        foreach (array_intersect_key($input, array_flip($eligible)) as $studentId => $row) {
            foreach ($components as $component) {
                $result = self::parse($row[$component['key']] ?? null, $component['max']);

                if ($result['error']) {
                    $errors["rows.{$studentId}.{$component['key']}"] = $result['error'];
                }

                $parsed[$studentId][$component['key']] = $result;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $changed = 0;

        DB::transaction(function () use ($parsed, $components, $formula, $classSubject, $classTerm, $by, &$changed): void {
            User::query()->lockForUpdate()->findOrFail($by->id);

            // Read after the lock so a double-submitted save sees the rows the first one wrote, and match the
            // unique key (term, student, subject) so a score saved under the student's previous class is found too.
            $existing = Score::query()
                ->where('term_id', $classTerm->term_id)
                ->where('subject_id', $classSubject->subject_id)
                ->whereIn('student_id', array_keys($parsed))
                ->get()
                ->keyBy('student_id');

            foreach ($parsed as $studentId => $cells) {
                $raw = [];
                $absent = [];

                foreach ($components as $component) {
                    $cell = $cells[$component['key']];
                    $raw[$component['key']] = $cell['value'];

                    if ($cell['absent']) {
                        $absent[] = $component['key'];
                    }
                }

                $current = $existing->get($studentId);
                $blank = collect($raw)->every(fn ($value): bool => $value === null) && $absent === [];

                if ($blank) {
                    // A blank row only clears this class's score, never one kept from the student's previous class.
                    if ($current && $current->school_class_id === $classSubject->school_class_id) {
                        $current->delete();
                        $changed++;
                    }

                    continue;
                }

                $attributes = [
                    'school_class_id' => $classSubject->school_class_id,
                    'ca1' => $raw['ca1'] ?? null,
                    'ca2' => $raw['ca2'] ?? null,
                    'ca3' => $raw['ca3'] ?? null,
                    'exam' => $raw['exam'] ?? null,
                    'absent' => $absent === [] ? null : $absent,
                    'total' => $formula->total($raw, $absent),
                    'updated_by' => $by->id,
                ];

                if ($current) {
                    $current->update($attributes);
                } else {
                    Score::query()->create([
                        ...$attributes,
                        'term_id' => $classTerm->term_id,
                        'student_id' => $studentId,
                        'subject_id' => $classSubject->subject_id,
                        'entered_by' => $by->id,
                    ]);
                }

                $changed++;
            }
        });

        $this->compiler->compile($classTerm);

        return $changed;
    }

    private static function trim(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
