<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Elective registration: which students of a class take which elective subjects this session (§6.3).
 * Score sheets list only registered students, so "not taking it" differs from "score not entered yet".
 */
class ElectiveController extends Controller
{
    public function edit(SchoolClass $schoolClass, CurrentTerm $currentTerm): View
    {
        $session = $currentTerm->session();
        $electives = $schoolClass->classSubjects()->where('is_elective', true)->with('subject')->get();

        $students = $session
            ? $schoolClass->enrollments()->where('academic_session_id', $session->id)->with('student')->get()
                ->pluck('student')->filter(fn ($student) => $student->status === 'active')->sortBy('last_name')->values()
            : collect();

        $registered = $session
            ? DB::table('student_subject')->where('academic_session_id', $session->id)
                ->whereIn('student_id', $students->pluck('id'))->get()
                ->groupBy('student_id')->map(fn ($rows) => $rows->pluck('subject_id')->all())
            : collect();

        return view('admin.classes.electives', [
            'schoolClass' => $schoolClass,
            'electives' => $electives,
            'students' => $students,
            'registered' => $registered,
            'session' => $session,
        ]);
    }

    public function update(Request $request, SchoolClass $schoolClass, CurrentTerm $currentTerm): RedirectResponse
    {
        $session = $currentTerm->session();
        abort_unless($session, 409);

        $electiveIds = $schoolClass->classSubjects()->where('is_elective', true)->pluck('subject_id')->all();
        $studentIds = $schoolClass->enrollments()->where('academic_session_id', $session->id)->pluck('student_id')->all();

        $request->validate(['registered' => ['nullable', 'array']]);

        $rows = collect($request->input('registered', []))
            ->only($studentIds)
            ->flatMap(fn (array $subjects, int|string $studentId) => collect($subjects)
                ->keys()
                ->filter(fn ($subjectId) => in_array((int) $subjectId, $electiveIds, true))
                ->map(fn ($subjectId): array => [
                    'student_id' => (int) $studentId,
                    'subject_id' => (int) $subjectId,
                    'academic_session_id' => $session->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));

        $kept = $rows->map(fn (array $row): string => $row['student_id'].'-'.$row['subject_id'])->all();
        $blocked = DB::table('student_subject')
            ->where('academic_session_id', $session->id)
            ->whereIn('student_id', $studentIds)->whereIn('subject_id', $electiveIds)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('scores')
                ->whereColumn('scores.student_id', 'student_subject.student_id')
                ->whereColumn('scores.subject_id', 'student_subject.subject_id')
                ->whereIn('scores.term_id', DB::table('terms')->where('academic_session_id', $session->id)->select('id')))
            ->get()
            ->reject(fn ($row): bool => in_array($row->student_id.'-'.$row->subject_id, $kept, true));

        if ($blocked->isNotEmpty()) {
            return back()->withInput()->with('error', $blocked->count().' registration(s) already have scores and cannot be removed. Clear those scores on the score sheet first.');
        }

        DB::transaction(function () use ($session, $studentIds, $electiveIds, $rows): void {
            DB::table('student_subject')
                ->where('academic_session_id', $session->id)
                ->whereIn('student_id', $studentIds)
                ->whereIn('subject_id', $electiveIds)
                ->delete();

            if ($rows->isNotEmpty()) {
                DB::table('student_subject')->insert($rows->all());
            }
        });

        return redirect()->route('admin.classes.electives.edit', $schoolClass)
            ->with('status', "Elective registration for {$schoolClass->name} saved ({$rows->count()} registrations).");
    }
}
