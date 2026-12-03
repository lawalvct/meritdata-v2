<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        return view('admin.classes.index', [
            'sections' => Section::query()
                ->orderBy('sort_order')
                ->with(['classes' => fn ($query) => $query->with(['classTeacher', 'scheme', 'nextClass'])->withCount('classSubjects')])
                ->get(),
            'defaultScheme' => AssessmentScheme::default(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.classes.form', [
            ...$this->formOptions(),
            'schoolClass' => new SchoolClass([
                'section_id' => $request->integer('section') ?: null,
                'is_active' => true,
                'level' => (int) SchoolClass::query()->max('level') + 1,
            ]),
        ]);
    }

    public function store(Request $request, CurrentTerm $currentTerm): RedirectResponse
    {
        $data = $this->validated($request);
        $schoolClass = DB::transaction(function () use ($data, $currentTerm): SchoolClass {
            $this->lockClassTeacher($data['class_teacher_id'] ?? null);
            $schoolClass = SchoolClass::query()->create($data);

            if ($schoolClass->is_active) {
                $currentTerm->classTermFor($schoolClass);
            }

            return $schoolClass;
        });

        return redirect()->route('admin.classes.show', $schoolClass)
            ->with('status', "{$schoolClass->name} added. Now choose the subjects it offers.");
    }

    public function show(SchoolClass $schoolClass, CurrentTerm $currentTerm): View
    {
        $schoolClass->load(['section', 'classTeacher', 'scheme', 'nextClass', 'classSubjects']);
        $offered = $schoolClass->classSubjects->keyBy('subject_id');

        return view('admin.classes.show', [
            'schoolClass' => $schoolClass,
            // Offered subjects in report-card order, then the rest alphabetically.
            'subjects' => Subject::query()->orderBy('name')->get()->sortBy([
                fn (Subject $a, Subject $b): int => $offered->has($b->id) <=> $offered->has($a->id),
                fn (Subject $a, Subject $b): int => ($offered->get($a->id)?->sort_order ?? 0) <=> ($offered->get($b->id)?->sort_order ?? 0),
            ])->values(),
            'offered' => $offered,
            'teachers' => $this->teachers(),
            'classTerm' => $currentTerm->exists() ? $currentTerm->classTermFor($schoolClass) : null,
            'activeTerm' => $currentTerm->term(),
        ]);
    }

    public function edit(SchoolClass $schoolClass): View
    {
        return view('admin.classes.form', [...$this->formOptions(), 'schoolClass' => $schoolClass]);
    }

    public function update(Request $request, SchoolClass $schoolClass, CurrentTerm $currentTerm): RedirectResponse
    {
        $data = $this->validated($request, $schoolClass);

        DB::transaction(function () use ($request, $schoolClass, $currentTerm, $data): void {
            $this->lockClassTeacher($data['class_teacher_id'] ?? null);
            $schoolClass->fill($data);
            $teacherChanged = $schoolClass->isDirty('class_teacher_id');
            $formulaChanged = $schoolClass->isDirty('assessment_scheme_id');
            $schoolClass->save();

            $classTerm = $schoolClass->is_active ? $currentTerm->classTermFor($schoolClass) : null;

            if ($classTerm && $teacherChanged) {
                $classTerm->update(['class_teacher_id' => $schoolClass->class_teacher_id]);
            }

            if ($formulaChanged && $request->boolean('apply_to_active')) {
                $currentTerm->refreshSchemes(collect([$schoolClass->load('scheme')]));
            }
        });

        return redirect()->route('admin.classes.show', $schoolClass)->with('status', "{$schoolClass->name} saved.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?SchoolClass $schoolClass = null): array
    {
        $validated = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:50', Rule::unique('school_classes')->ignore($schoolClass)],
            'level' => ['required', 'integer', 'between:0,255'],
            'next_class_id' => ['nullable', 'exists:school_classes,id', Rule::notIn(array_filter([$schoolClass?->id]))],
            'class_teacher_id' => ['nullable', Rule::exists('users', 'id')->withoutTrashed()->whereIn('role', $this->teachingRoles())],
            'assessment_scheme_id' => ['nullable', 'exists:assessment_schemes,id'],
        ], [
            'next_class_id.not_in' => 'A class cannot be promoted into itself.',
        ]);

        return [...$validated, 'is_active' => $request->boolean('is_active')];
    }

    private function lockClassTeacher(?int $teacherId): void
    {
        if ($teacherId !== null && ! User::query()->lockForUpdate()->find($teacherId)) {
            throw ValidationException::withMessages(['class_teacher_id' => 'The selected class teacher is no longer available.']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'sections' => Section::query()->orderBy('sort_order')->pluck('name', 'id'),
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'teachers' => $this->teachers(),
            'schemes' => AssessmentScheme::query()->orderBy('name')->get(),
            'defaultScheme' => AssessmentScheme::default(),
        ];
    }

    /**
     * Everyone who can be given a class or subject: staff, admins and directors.
     *
     * @return Collection<int, string>
     */
    private function teachers(): Collection
    {
        return User::query()
            ->whereIn('role', $this->teachingRoles())
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * @return list<string>
     */
    private function teachingRoles(): array
    {
        return [Role::Staff->value, Role::Admin->value, Role::Director->value];
    }
}
