<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Term;
use App\Models\TermResult;
use App\Services\CurrentTerm;
use App\Services\ResultCompiler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Results hub (REBUILD_PLAN §5.1, §8.3): per-class entry progress, the visibility switches (shown by
 * default), score locks and recalculation. Defaults to the active term; older terms via the picker.
 */
class ResultController extends Controller
{
    public function index(CurrentTerm $currentTerm, ?Term $term = null): View|RedirectResponse
    {
        return $this->show($term, $currentTerm);
    }

    private function show(?Term $term, CurrentTerm $currentTerm): View|RedirectResponse
    {
        $term ??= $currentTerm->term();

        if (! $term) {
            return redirect()->route('admin.sessions.index')->with('error', 'Set the active term first.');
        }

        $term->load('academicSession');

        $rows = ClassTerm::query()->where('term_id', $term->id)->with('schoolClass.section')->get()
            ->sortBy(fn (ClassTerm $ct): string => sprintf('%03d', $ct->schoolClass->level).$ct->schoolClass->name)
            ->map(fn (ClassTerm $classTerm): array => [
                'classTerm' => $classTerm,
                ...$this->progress($classTerm, $term),
            ])->values();

        return view('admin.results.index', [
            'term' => $term,
            'rows' => $rows,
            'terms' => Term::query()->with('academicSession')->get()->sortByDesc(fn (Term $t): string => $t->academicSession->name.$t->term),
            'isActive' => $currentTerm->term()?->is($term),
        ]);
    }

    public function termVisibility(Term $term): RedirectResponse
    {
        $term->update(['results_visible' => ! $term->results_visible]);

        return back()->with('status', $term->results_visible
            ? "{$term->label} results are now visible to students and parents."
            : "{$term->label} results are hidden from students and parents.");
    }

    public function classVisibility(Term $term, SchoolClass $schoolClass): RedirectResponse
    {
        $classTerm = $this->classTerm($term, $schoolClass);
        $classTerm->update(['results_visible' => ! $classTerm->results_visible]);

        return back()->with('status', $classTerm->results_visible
            ? "{$schoolClass->name} results are visible."
            : "{$schoolClass->name} results are hidden from students and parents.");
    }

    public function lock(Term $term, SchoolClass $schoolClass): RedirectResponse
    {
        $classTerm = $this->classTerm($term, $schoolClass);
        $classTerm->update(['scores_locked' => ! $classTerm->scores_locked]);

        return back()->with('status', $classTerm->scores_locked ? "{$schoolClass->name} scores are locked." : "{$schoolClass->name} scores are unlocked.");
    }

    public function recalculate(Term $term, SchoolClass $schoolClass, ResultCompiler $compiler): RedirectResponse
    {
        $compiler->compile($this->classTerm($term, $schoolClass));

        return back()->with('status', "{$schoolClass->name} results recalculated.");
    }

    private function classTerm(Term $term, SchoolClass $schoolClass): ClassTerm
    {
        return ClassTerm::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->firstOrFail();
    }

    /**
     * @return array{students: int, expected: int, entered: int, provisional: int, reports: int}
     */
    private function progress(ClassTerm $classTerm, Term $term): array
    {
        $classId = $classTerm->school_class_id;
        $studentIds = Enrollment::query()->where('academic_session_id', $term->academic_session_id)->where('school_class_id', $classId)
            ->whereHas('student', fn ($query) => $query->where('status', 'active'))->pluck('student_id');

        $subjects = ClassSubject::query()->where('school_class_id', $classId)->get();
        $electives = $subjects->where('is_elective', true)->pluck('subject_id');

        $registrations = $electives->isEmpty() ? 0 : DB::table('student_subject')
            ->where('academic_session_id', $term->academic_session_id)->whereIn('student_id', $studentIds)->whereIn('subject_id', $electives)->count();

        $results = TermResult::query()->where('term_id', $term->id)->where('school_class_id', $classId);

        return [
            'students' => $studentIds->count(),
            'expected' => $studentIds->count() * $subjects->where('is_elective', false)->count() + $registrations,
            'entered' => Score::query()->where('term_id', $term->id)->where('school_class_id', $classId)->whereIn('student_id', $studentIds)->whereNotNull('total')->count(),
            'provisional' => (clone $results)->where('is_provisional', true)->count(),
            'reports' => (clone $results)->where('subjects_counted', '>', 0)->count(),
        ];
    }
}
