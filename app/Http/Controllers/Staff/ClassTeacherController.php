<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CommentBank;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\TermResult;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "My Class": the class teacher's attendance and remarks sheet (REBUILD_PLAN §5.1, §8.3).
 * Admins and directors can open any class with ?class=.
 */
class ClassTeacherController extends Controller
{
    public function __construct(private CurrentTerm $currentTerm) {}

    public function edit(Request $request): View
    {
        abort_unless($this->currentTerm->exists(), 409, 'There is no active term yet.');

        $classes = $this->classesFor($request);
        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();

        if (! $class) {
            return view('staff.my-class.edit', ['classes' => $classes, 'class' => null, 'rows' => collect(), 'term' => null, 'classTerm' => null]);
        }

        $classTerm = $this->currentTerm->classTermFor($class)->load('term');
        $term = $classTerm->term;
        $enrollments = $this->enrollments($class);
        $bank = CommentBank::query()->get();
        $results = TermResult::query()->where('term_id', $term->id)->whereIn('student_id', $enrollments->pluck('student_id'))->get()->keyBy('student_id');

        return view('staff.my-class.edit', [
            'classes' => $classes,
            'class' => $class,
            'term' => $term,
            'classTerm' => $classTerm,
            'rows' => $enrollments->map(fn (Enrollment $enrollment): array => [
                'student' => $enrollment->student,
                'present' => old("rows.{$enrollment->student_id}.times_present", $results->get($enrollment->student_id)?->times_present),
                'remark' => old("rows.{$enrollment->student_id}.teacher_remark", $results->get($enrollment->student_id)?->teacher_remark ?? $this->suggested($results->get($enrollment->student_id), $bank)),
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $class = $this->classesFor($request)->firstWhere('id', $request->integer('class'));
        abort_unless($class, 403);

        $classTerm = $this->currentTerm->classTermFor($class)->load('term');
        $term = $classTerm->term;
        $studentIds = $this->enrollments($class)->pluck('student_id')->all();

        $request->validate([
            'rows' => ['nullable', 'array'],
            'rows.*.times_present' => ['nullable', 'integer', 'min:0', $term->days_opened ? 'max:'.$term->days_opened : 'max:366'],
            'rows.*.teacher_remark' => ['nullable', 'string', 'max:255'],
        ], [
            'rows.*.times_present.max' => 'Cannot be more than the days school opened ('.$term->days_opened.').',
            'rows.*.times_present.integer' => 'Enter a whole number of days.',
        ]);

        foreach (array_intersect_key($request->input('rows', []), array_flip($studentIds)) as $studentId => $row) {
            TermResult::query()->updateOrCreate(
                ['term_id' => $term->id, 'student_id' => $studentId],
                [
                    'school_class_id' => $class->id,
                    'times_present' => ($row['times_present'] ?? '') === '' ? null : (int) $row['times_present'],
                    'teacher_remark' => trim((string) ($row['teacher_remark'] ?? '')) ?: null,
                ],
            );
        }

        return redirect()->route('staff.my-class.edit', ['class' => $class->id])->with('status', 'Attendance and remarks saved.');
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    /**
     * The comment bank's remark for the student's average (shown pre-filled, saved only if the teacher saves).
     *
     * @param  Collection<int, CommentBank>  $bank
     */
    private function suggested(?TermResult $result, $bank): ?string
    {
        if (! $result || $result->subjects_counted === 0) {
            return null;
        }

        return $bank->first(fn (CommentBank $row): bool => $result->average >= $row->min_avg && $result->average <= $row->max_avg)?->teacher_comment;
    }

    private function classesFor(Request $request)
    {
        return SchoolClass::query()->active()
            ->when(! $request->user()->isAdministrator(), fn ($query) => $query->where('class_teacher_id', $request->user()->id))
            ->ordered()->get();
    }

    /**
     * @return Collection<int, Enrollment>
     */
    private function enrollments(SchoolClass $class)
    {
        return $class->enrollments()
            ->where('academic_session_id', $this->currentTerm->session()?->id)
            ->with('student')->get()
            ->filter(fn (Enrollment $enrollment): bool => $enrollment->student->status === 'active')
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name.$enrollment->student->first_name)
            ->values();
    }
}
