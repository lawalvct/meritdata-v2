<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use App\Services\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The end-of-session wizard (REBUILD_PLAN §5.2): create the next session, promote, then set it active.
 */
class PromotionController extends Controller
{
    public function index(CurrentTerm $currentTerm, PromotionService $promotion, ?AcademicSession $session = null): View|RedirectResponse
    {
        $session ??= $currentTerm->session();

        if (! $session) {
            return redirect()->route('admin.sessions.index')->with('error', 'Create and activate a session first.');
        }

        $target = AcademicSession::query()->where('name', '>', $session->name)->orderBy('name')->first();
        $candidates = $promotion->candidates($session)->groupBy(fn (array $row): int => $row['enrollment']->school_class_id);

        return view('admin.promotion.index', [
            'session' => $session,
            'target' => $target,
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(),
            'groups' => $candidates->map(fn ($rows) => ['class' => $rows->first()['enrollment']->schoolClass, 'rows' => $rows])->values(),
            'classes' => SchoolClass::query()->active()->ordered()->pluck('name', 'id'),
            'pass' => (float) config('school.promotion_pass_mark'),
        ]);
    }

    public function store(Request $request, AcademicSession $session, PromotionService $promotion, CurrentTerm $currentTerm): RedirectResponse
    {
        $validated = $request->validate([
            'target_id' => ['required', Rule::exists('academic_sessions', 'id'), Rule::notIn([$session->id])],
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.action' => ['required', Rule::in(PromotionService::ACTIONS)],
            'decisions.*.class_id' => ['nullable', 'required_if:decisions.*.action,promote', Rule::exists('school_classes', 'id')->where('is_active', true)],
        ], [
            'target_id.not_in' => 'Choose a different session to promote into.',
            'decisions.*.class_id.required_if' => 'Choose the class each promoted student moves to.',
        ]);

        $target = AcademicSession::query()->findOrFail($validated['target_id']);
        $counts = $promotion->apply($session, $target, $validated['decisions']);

        $message = "Promotion done: {$counts['promote']} promoted, {$counts['repeat']} repeating, {$counts['graduate']} graduating, {$counts['withdraw']} withdrawn".($counts['skipped'] ? ", {$counts['skipped']} already done." : '.');

        if ($request->boolean('activate')) {
            $first = $target->terms()->where('term', 1)->first();

            if ($first) {
                $currentTerm->activate($first);
                $message .= " {$first->label} is now the active term.";
            }
        }

        return redirect()->route('admin.promotion.index', $session)->with('status', $message);
    }
}
