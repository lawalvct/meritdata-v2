<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
            'subjects.*.teacher_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', [Role::Staff->value, Role::Admin->value, Role::Director->value])],
            'subjects.*.is_elective' => ['nullable', 'boolean'],
            'subjects.*.sort_order' => ['nullable', 'integer', 'between:0,255'],
        ]);

        $offered = collect($validated['subjects'] ?? [])
            ->only(Subject::query()->pluck('id')->all())
            ->filter(fn (array $row): bool => (bool) ($row['offered'] ?? false));

        DB::transaction(function () use ($schoolClass, $offered): void {
            // Phase 4 adds a check that refuses to drop a subject that already has scores.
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
