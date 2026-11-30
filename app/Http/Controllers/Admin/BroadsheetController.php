<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Term;
use App\Models\TermResult;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The broadsheet: every student's subject totals, term total, average and position for a class.
 */
class BroadsheetController extends Controller
{
    public function show(Term $term, SchoolClass $schoolClass): View
    {
        return view('admin.results.broadsheet', [...$this->matrix($term, $schoolClass), 'term' => $term->load('academicSession'), 'class' => $schoolClass]);
    }

    public function pdf(Term $term, SchoolClass $schoolClass): Response
    {
        return Pdf::loadView('pdf.broadsheet', [
            ...$this->matrix($term, $schoolClass),
            'term' => $term->load('academicSession'),
            'class' => $schoolClass,
        ])->setPaper('a4', 'landscape')
            ->download(str("{$schoolClass->name} {$term->name} broadsheet")->slug().'.pdf');
    }

    public function export(Term $term, SchoolClass $schoolClass): BinaryFileResponse
    {
        ['subjects' => $subjects, 'rows' => $rows] = $this->matrix($term, $schoolClass);

        $path = tempnam(sys_get_temp_dir(), 'broadsheet').'.xlsx';
        $writer = SimpleExcelWriter::create($path)->noHeaderRow();
        $writer->addRow(['Pos', 'Admission no', 'Name', ...$subjects->map(fn (ClassSubject $cs): string => $cs->subject->code)->all(), 'Total', 'Average']);

        foreach ($rows as $row) {
            $writer->addRow([
                $row['result']->position, $row['result']->student->admission_no, $row['result']->student->full_name,
                ...$subjects->map(fn (ClassSubject $cs) => $row['scores'][$cs->subject_id] ?? null)->all(),
                (float) $row['result']->total, (float) $row['result']->average,
            ]);
        }

        $writer->close();

        return response()->download($path, str("{$schoolClass->name} {$term->name} broadsheet")->slug().'.xlsx')->deleteFileAfterSend();
    }

    /**
     * @return array{subjects: Collection<int, ClassSubject>, rows: Collection<int, array{result: TermResult, scores: array<int, string>}>}
     */
    private function matrix(Term $term, SchoolClass $schoolClass): array
    {
        ClassTerm::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->firstOrFail();

        $subjects = ClassSubject::query()->with('subject')->where('school_class_id', $schoolClass->id)->orderBy('sort_order')->get();
        $results = TermResult::query()->with('student')->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->get()
            ->sortBy(fn (TermResult $result): array => [$result->position ?? PHP_INT_MAX, $result->student->last_name])->values();

        $scores = Score::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->whereNotNull('total')->get()
            ->groupBy('student_id')->map(fn ($rows) => $rows->pluck('total', 'subject_id')->map(fn ($total): float => round((float) $total, 1))->all());

        return [
            'subjects' => $subjects,
            'rows' => $results->map(fn (TermResult $result): array => ['result' => $result, 'scores' => $scores->get($result->student_id, [])]),
        ];
    }
}
