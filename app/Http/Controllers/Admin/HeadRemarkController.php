<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassTerm;
use App\Models\CommentBank;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\TermResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The head's remark for a whole class on one screen, pre-filled from the comment bank by average.
 */
class HeadRemarkController extends Controller
{
    public function edit(Term $term, SchoolClass $schoolClass): View
    {
        ClassTerm::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->firstOrFail();
        $bank = CommentBank::query()->get();

        $rows = TermResult::query()->with('student')->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->get()
            ->sortBy(fn (TermResult $result): string => $result->student->last_name.$result->student->first_name)->values()
            ->map(fn (TermResult $result): array => [
                'result' => $result,
                'remark' => old("rows.{$result->student_id}", $result->head_remark ?? ($result->subjects_counted
                    ? $bank->first(fn (CommentBank $row): bool => $result->average >= $row->min_avg && $result->average <= $row->max_avg)?->head_comment
                    : null)),
            ]);

        return view('admin.results.head-remarks', ['term' => $term->load('academicSession'), 'class' => $schoolClass, 'rows' => $rows]);
    }

    public function update(Request $request, Term $term, SchoolClass $schoolClass): RedirectResponse
    {
        $request->validate(['rows' => ['nullable', 'array'], 'rows.*' => ['nullable', 'string', 'max:255']]);

        $results = TermResult::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->get()->keyBy('student_id');

        foreach ($request->input('rows', []) as $studentId => $remark) {
            $results->get((int) $studentId)?->update(['head_remark' => trim((string) $remark) ?: null]);
        }

        return back()->with('status', 'Head remarks saved.');
    }
}
