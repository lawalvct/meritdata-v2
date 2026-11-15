<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentScheme;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Makes a formula the school-wide default for every class without its own override.
 */
class DefaultSchemeController extends Controller
{
    public function update(Request $request, AssessmentScheme $scheme, CurrentTerm $currentTerm): RedirectResponse
    {
        Setting::put(['default_scheme_id' => $scheme->id]);

        $message = "{$scheme->name} is now the school default.";

        if ($request->boolean('apply_to_active')) {
            $updated = $currentTerm->refreshSchemes(
                SchoolClass::query()->active()->whereNull('assessment_scheme_id')->get(),
            );
            $message .= ' '.trans_choice('{0} No class in the active term needed updating.|{1} :count class now uses it this term.|[2,*] :count classes now use it this term.', $updated);
        }

        return redirect()->route('admin.schemes.index')->with('status', $message);
    }
}
