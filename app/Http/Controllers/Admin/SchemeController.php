<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SchemeRequest;
use App\Models\AssessmentScheme;
use App\Models\Section;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Score formulas (REBUILD_PLAN §6.1). Each class copies its formula into the term when the
 * term becomes active, so editing a formula never changes past reports.
 */
class SchemeController extends Controller
{
    public function index(): View
    {
        $schemes = AssessmentScheme::query()->withCount('overridingClasses')->orderBy('name')->get();

        return view('admin.schemes.index', [
            'schemes' => $schemes,
            'usage' => $schemes->mapWithKeys(fn (AssessmentScheme $scheme): array => [
                $scheme->id => $scheme->classesUsingIt()->active()->count(),
            ]),
            'sections' => Section::query()->orderBy('sort_order')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.schemes.form', [
            'scheme' => new AssessmentScheme([
                'components' => AssessmentScheme::default()?->components ?? [],
                'term_weights' => ['1' => 1, '2' => 1, '3' => 1],
            ]),
        ]);
    }

    public function store(SchemeRequest $request): RedirectResponse
    {
        $scheme = AssessmentScheme::query()->create([
            'name' => $request->validated('name'),
            'components' => $request->components(),
            'term_weights' => $request->termWeights(),
        ]);

        return redirect()->route('admin.schemes.index')
            ->with('status', "{$scheme->name} added. Choose it on a class, or apply it to a whole section.");
    }

    public function edit(AssessmentScheme $scheme): View
    {
        return view('admin.schemes.form', [
            'scheme' => $scheme,
            'usage' => $scheme->classesUsingIt()->active()->count(),
        ]);
    }

    public function update(SchemeRequest $request, AssessmentScheme $scheme, CurrentTerm $currentTerm): RedirectResponse
    {
        $scheme->update([
            'name' => $request->validated('name'),
            'components' => $request->components(),
            'term_weights' => $request->termWeights(),
        ]);

        $message = "{$scheme->name} saved.";

        if ($request->boolean('apply_to_active')) {
            $updated = $currentTerm->refreshSchemes($scheme->classesUsingIt()->active()->with('scheme')->get());
            $message .= ' '.trans_choice('{0} No class in the active term needed updating.|{1} :count class now uses it this term.|[2,*] :count classes now use it this term.', $updated);
        }

        return redirect()->route('admin.schemes.index')->with('status', $message);
    }

    public function destroy(AssessmentScheme $scheme): RedirectResponse
    {
        if ($scheme->isDefault() || $scheme->overridingClasses()->exists()) {
            return back()->with('error', "{$scheme->name} is in use. Make another formula the default or move its classes first.");
        }

        $scheme->delete();

        return redirect()->route('admin.schemes.index')->with('status', "{$scheme->name} deleted. Past terms keep their copy.");
    }
}
