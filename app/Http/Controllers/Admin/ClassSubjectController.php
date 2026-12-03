<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves which subjects a class offers, who teaches each, which are electives, and report order.
 */
class ClassSubjectController extends Controller
{
    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'subjects' => ['nullable', 'array'],
            'subjects.*.offered' => ['nullable', 'boolean'],
            'subjects.*.teacher_id' => ['nullable', Rule::exists('users', 'id')->withoutTrashed()->whereIn('role', [Role::Staff->value, Role::Admin->value, Role::Director->value])],
            'subjects.*.is_elective' => ['nullable', 'boolean'],
            'subjects.*.sort_order' => ['nullable', 'integer', 'between:0,255'],
        ]);

        $offered = collect($validated['subjects'] ?? [])
            ->only(Subject::query()->pluck('id')->all())
            ->filter(fn (array $row): bool => (bool) ($row['offered'] ?? false));

        $withScores = $schoolClass->classSubjects()
            ->whereNotIn('subject_id', $offered->keys())
            ->whereIn('subject_id', Score::query()->where('school_class_id', $schoolClass->id)->select('subject_id'))
            ->with('subject')->get();

        if ($withScores->isNotEmpty()) {
            return back()->withInput()->with('error', 'These subjects already have scores and cannot be removed: '.$withScores->pluck('subject.name')->implode(', ').'.');
        }

        DB::transaction(function () use ($schoolClass, $offered): void {
            $teacherIds = $offered->pluck('teacher_id')->filter()->unique();
            $availableTeacherIds = User::query()->whereKey($teacherIds->all())->orderBy('id')->lockForUpdate()->pluck('id');

            if ($availableTeacherIds->count() !== $teacherIds->count()) {
                throw ValidationException::withMessages(['subjects' => 'A selected subject teacher is no longer available.']);
            }

            $schoolClass->classSubjects()->whereNotIn('subject_id', $offered->keys())->delete();

            foreach ($offered as $subjectId => $row) {
                ClassSubject::query()->updateOrCreate(
                    ['school_class_id' => $schoolClass->id, 'subject_id' => $subjectId],
                    [
                        'teacher_id' => $row['teacher_id'] ?? null,
                        'is_elective' => (bool) ($row['is_elective'] ?? false),
                        'sort_order' => (int) ($row['sort_order'] ?? 0),
                    ],
                );
            }
        });

        return redirect()->route('admin.classes.show', $schoolClass)
            ->with('status', "Subjects for {$schoolClass->name} saved ({$offered->count()} offered).");
    }
}
