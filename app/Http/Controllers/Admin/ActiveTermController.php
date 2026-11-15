<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Term;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches the active session and term. Score sheets, dashboards and reports follow it (§6.2).
 */
class ActiveTermController extends Controller
{
    public function update(Request $request, CurrentTerm $currentTerm): RedirectResponse
    {
        $validated = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        $term = Term::query()->with('academicSession')->findOrFail($validated['term_id']);
        $currentTerm->activate($term);

        return back()->with('status', "{$term->label} is now the active term.");
    }
}
