<?php

namespace App\Http\Controllers;

use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\TermResult;
use App\Services\ReportCardData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Report cards as a page, a PDF, and a whole-class PDF. Access follows TermResultPolicy.
 */
class ReportCardController extends Controller
{
    public function __construct(private ReportCardData $data) {}

    public function show(Request $request, TermResult $termResult): View
    {
        Gate::authorize('view', $termResult);

        return view('reports.show', [
            'card' => $this->data->forResult($termResult->load('term')),
            'back' => url()->previous() !== $request->url() ? url()->previous() : route('dashboard'),
        ]);
    }

    public function pdf(TermResult $termResult): Response
    {
        Gate::authorize('view', $termResult);
        $card = $this->data->forResult($termResult->load('term'));

        return $this->render([$card], $card['student']->admission_no.'-'.$card['term']->name);
    }

    /**
     * Every report card of a class in one PDF (admins, directors and that class's teacher).
     */
    public function classPdf(Request $request, Term $term, SchoolClass $schoolClass): Response
    {
        $classTerm = ClassTerm::query()->where('term_id', $term->id)->where('school_class_id', $schoolClass->id)->firstOrFail();

        abort_unless($request->user()->isAdministrator() || $classTerm->class_teacher_id === $request->user()->id, 403);

        $cards = $this->data->forClassTerm($classTerm);

        abort_if($cards === [], 404, 'There are no report cards for this class yet.');

        return $this->render(array_values($cards), $schoolClass->name.'-'.$term->name.'-'.$term->academicSession->name);
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     */
    private function render(array $cards, string $name): Response
    {
        return Pdf::loadView('reports.pdf', ['cards' => $cards, 'title' => 'Report cards'])
            ->setPaper('a4')
            ->download(str($name)->slug().'.pdf');
    }
}
