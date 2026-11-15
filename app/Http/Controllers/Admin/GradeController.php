<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * The grading scale: one school-wide scale, plus an optional scale per section that replaces it.
 */
class GradeController extends Controller
{
    public function edit(Request $request): View
    {
        $sections = Section::query()->orderBy('sort_order')->get();
        $section = $sections->firstWhere('id', $request->integer('section')) ?? null;

        $grades = Grade::query()
            ->where('section_id', $section?->id)
            ->orderByDesc('min_score')
            ->get(['min_score', 'max_score', 'grade', 'remark']);

        return view('admin.grades.edit', [
            'sections' => $sections,
            'section' => $section,
            'grades' => $grades,
            'sectionsWithOwnScale' => Grade::query()->whereNotNull('section_id')->distinct()->pluck('section_id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = ValidatorFactory::make(
            $request->all(),
            [
                'section_id' => ['nullable', 'exists:sections,id'],
                'rows' => [$request->filled('section_id') ? 'nullable' : 'required', 'array', 'max:20'],
                'rows.*.min_score' => ['required', 'numeric', 'between:0,100'],
                'rows.*.max_score' => ['required', 'numeric', 'between:0,100', 'gte:rows.*.min_score'],
                'rows.*.grade' => ['required', 'string', 'max:5'],
                'rows.*.remark' => ['required', 'string', 'max:50'],
            ],
            [
                'rows.required' => 'The school-wide scale needs at least one grade.',
                'rows.*.max_score.gte' => 'Each "to" score must be at least its "from" score.',
            ],
        )->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $starts = collect($validator->getData()['rows'] ?? [])->map(fn (array $row): float => (float) $row['min_score']);

            if ($starts->duplicates()->isNotEmpty()) {
                $validator->errors()->add('rows', 'Two grades start at the same score.');
            }

            if ($starts->isNotEmpty() && $starts->min() > 0) {
                $validator->errors()->add('rows', 'The lowest grade must start at 0 so every score gets a grade.');
            }
        })->validate();

        $rows = collect($validated['rows'] ?? [])->values();
        $sectionId = $request->filled('section_id') ? $request->integer('section_id') : null;

        DB::transaction(function () use ($rows, $sectionId): void {
            Grade::query()->where('section_id', $sectionId)->delete();

            foreach ($rows as $row) {
                Grade::query()->create([
                    'section_id' => $sectionId,
                    'min_score' => $row['min_score'],
                    'max_score' => $row['max_score'],
                    'grade' => strtoupper(trim($row['grade'])),
                    'remark' => trim($row['remark']),
                ]);
            }
        });

        $message = match (true) {
            $sectionId === null => 'School-wide grading scale saved.',
            $rows->isEmpty() => 'This section now uses the school-wide scale.',
            default => 'Section grading scale saved.',
        };

        return redirect()
            ->route('admin.settings.grades.edit', array_filter(['section' => $sectionId]))
            ->with('status', $message);
    }
}
