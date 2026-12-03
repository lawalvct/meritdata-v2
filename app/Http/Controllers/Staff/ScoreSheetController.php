<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use App\Services\ScoreSheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\SimpleExcel\SimpleExcelReader;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "My Subjects" and the score sheet (REBUILD_PLAN §5.4).
 */
class ScoreSheetController extends Controller
{
    public function __construct(private CurrentTerm $currentTerm, private ScoreSheet $sheet) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $term = $this->currentTerm->term();
        $isAdministrator = $user->isAdministrator();
        $classes = $isAdministrator && $term ? SchoolClass::query()->active()->ordered()->pluck('name', 'id') : collect();
        $requestedClassId = $request->integer('class');
        $showAllClasses = $request->query('class') === 'all' || $request->boolean('all');
        $classId = $classes->has($requestedClassId) ? $requestedClassId : ($showAllClasses ? null : $classes->keys()->first());

        return view('staff.subjects.index', [
            'cards' => $this->sheet->cardsFor($user, $isAdministrator, $classId),
            'term' => $term,
            'classId' => $classId,
            'classes' => $classes,
            'canSeeAll' => $isAdministrator,
        ]);
    }

    public function edit(ClassSubject $classSubject): View
    {
        Gate::authorize('update', $classSubject);
        $classTerm = $this->classTerm($classSubject);

        $students = $this->sheet->students($classSubject, $classTerm);
        $scores = $this->sheet->scores($classSubject, $classTerm);

        $values = $students->mapWithKeys(function ($student) use ($scores, $classTerm): array {
            $score = $scores->get($student->id);

            return [$student->id => collect($classTerm->formula()->components())->mapWithKeys(fn (array $component): array => [
                $component['key'] => in_array($component['key'], $score?->absent ?? [], true)
                    ? 'ABS'
                    : ($score?->{$component['key']} !== null ? (string) (float) $score->{$component['key']} : ''),
            ])->all()];
        })->all();

        return view('staff.scores.edit', [
            'classSubject' => $classSubject->load(['subject', 'schoolClass']),
            'classTerm' => $classTerm,
            'term' => $classTerm->term,
            'components' => $classTerm->formula()->components(),
            'students' => $students,
            'values' => old('rows', $values),
            'grades' => $this->grades($classSubject),
        ]);
    }

    public function update(Request $request, ClassSubject $classSubject): RedirectResponse
    {
        Gate::authorize('update', $classSubject);
        $classTerm = $this->classTerm($classSubject);

        if ($classTerm->scores_locked) {
            return back()->with('error', 'Scores for this class are locked. Ask an admin to unlock them.');
        }

        $request->validate(['rows' => ['nullable', 'array']]);
        $saved = $this->sheet->save($classSubject, $classTerm, $request->input('rows', []), $request->user());

        return redirect()->route('staff.scores.edit', $classSubject)->with('status', "Scores saved ({$saved} ".str('student')->plural($saved).').');
    }

    /**
     * An Excel sheet pre-filled with names, to fill in offline and upload back.
     */
    public function export(ClassSubject $classSubject): BinaryFileResponse
    {
        Gate::authorize('update', $classSubject);
        $classTerm = $this->classTerm($classSubject);
        $components = $classTerm->formula()->components();
        $scores = $this->sheet->scores($classSubject, $classTerm);

        $path = tempnam(sys_get_temp_dir(), 'scores').'.xlsx';
        $writer = SimpleExcelWriter::create($path)->noHeaderRow();

        $writer->addRow([
            'Admission no', 'Name',
            ...array_map(fn (array $c): string => $c['label'].' /'.(float) $c['max'], $components),
        ]);

        foreach ($this->sheet->students($classSubject, $classTerm) as $student) {
            $score = $scores->get($student->id);
            $writer->addRow([
                $student->admission_no,
                $student->full_name,
                ...array_map(fn (array $c) => in_array($c['key'], $score?->absent ?? [], true) ? 'ABS' : $score?->{$c['key']}, $components),
            ]);
        }

        $writer->close();

        return response()->download($path, str($classSubject->schoolClass->name.' '.$classSubject->subject->name)->slug().'-scores.xlsx')->deleteFileAfterSend();
    }

    /**
     * Upload a filled sheet. Rows are matched by admission number; nothing is saved unless every row is valid.
     */
    public function import(Request $request, ClassSubject $classSubject): RedirectResponse
    {
        Gate::authorize('update', $classSubject);
        $classTerm = $this->classTerm($classSubject);

        if ($classTerm->scores_locked) {
            return back()->with('error', 'Scores for this class are locked. Ask an admin to unlock them.');
        }

        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048']], [
            'file.required' => 'Choose the filled-in sheet.',
            'file.mimes' => 'Upload the .xlsx (or .csv) file you downloaded.',
        ]);

        $upload = $request->file('file');
        $components = $classTerm->formula()->components();
        $byAdmission = $this->sheet->students($classSubject, $classTerm)->keyBy('admission_no');
        $rows = [];

        foreach (SimpleExcelReader::create($upload->getRealPath(), $upload->getClientOriginalExtension() ?: 'xlsx')->noHeaderRow()->getRows() as $index => $cells) {
            if ($index === 0) {
                continue;
            }

            $student = $byAdmission->get(trim((string) ($cells[0] ?? '')));

            if (! $student) {
                continue;
            }

            foreach ($components as $position => $component) {
                $rows[$student->id][$component['key']] = $cells[2 + $position] ?? '';
            }
        }

        if ($rows === []) {
            return back()->with('error', 'No matching students found. Use the downloaded sheet and keep the Admission no column.');
        }

        try {
            $saved = $this->sheet->save($classSubject, $classTerm, $rows, $request->user());
        } catch (ValidationException $e) {
            $lines = collect($e->errors())->map(function (array $messages, string $key) use ($byAdmission): string {
                [, $studentId, $slot] = explode('.', $key);

                return ($byAdmission->firstWhere('id', (int) $studentId)?->admission_no ?? $studentId)." ({$slot}): ".$messages[0];
            })->take(8)->implode('; ');

            return back()->with('error', "Nothing was imported. Fix these and upload again: {$lines}");
        }

        return redirect()->route('staff.scores.edit', $classSubject)->with('status', "Imported scores for {$saved} students.");
    }

    /**
     * The grading bands for the class's section (its own scale, else the school-wide one), highest first.
     *
     * @return list<array{min: float, grade: string}>
     */
    private function grades(ClassSubject $classSubject): array
    {
        $sectionId = $classSubject->schoolClass->section_id;
        $own = Grade::query()->where('section_id', $sectionId)->exists();

        return Grade::query()->where('section_id', $own ? $sectionId : null)
            ->orderByDesc('min_score')->get()
            ->map(fn (Grade $grade): array => ['min' => $grade->min_score, 'grade' => $grade->grade])->all();
    }

    private function classTerm(ClassSubject $classSubject): ClassTerm
    {
        abort_unless($this->currentTerm->exists(), 409, 'There is no active term yet.');

        return $this->currentTerm->classTermFor($classSubject->schoolClass)->load('term');
    }
}
