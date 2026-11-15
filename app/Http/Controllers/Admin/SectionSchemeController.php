<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Use for all classes in this section": sets the formula override on a whole section at once.
 */
class SectionSchemeController extends Controller
{
    public function update(Request $request, AssessmentScheme $scheme, CurrentTerm $currentTerm): RedirectResponse
    {
        $validated = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
        ], [
            'section_id.required' => 'Choose a section.',
        ]);

        $section = Section::query()->findOrFail($validated['section_id']);
        $classes = SchoolClass::query()->where('section_id', $section->id)->get();

        SchoolClass::query()->whereKey($classes->modelKeys())->update(['assessment_scheme_id' => $scheme->id]);

        $message = trans_choice('{0} :section has no classes yet.|{1} :count :section class now uses :scheme.|[2,*] All :count :section classes now use :scheme.', $classes->count(), [
            'section' => $section->name,
            'scheme' => $scheme->name,
        ]);

        if ($request->boolean('apply_to_active')) {
            $currentTerm->refreshSchemes(
                SchoolClass::query()->whereKey($classes->modelKeys())->active()->with('scheme')->get(),
            );
            $message .= ' The active term uses it too.';
        }

        return redirect()->route('admin.schemes.index')->with('status', $message);
    }
}
