<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;

/**
 * Lock or unlock score entry for a class in the active term (REBUILD_PLAN §5.1).
 */
class ClassLockController extends Controller
{
    public function update(SchoolClass $schoolClass, CurrentTerm $currentTerm): RedirectResponse
    {
        abort_unless($currentTerm->exists(), 409);

        $classTerm = $currentTerm->classTermFor($schoolClass);
        $classTerm->update(['scores_locked' => ! $classTerm->scores_locked]);

        return back()->with('status', $classTerm->scores_locked
            ? "{$schoolClass->name} scores are now locked."
            : "{$schoolClass->name} scores are unlocked.");
    }
}
