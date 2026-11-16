<?php

namespace App\Http\Controllers\Portal;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\CurrentTerm;
use App\Services\ImageStore;
use App\Services\PortalResults;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Student home (photo, class, result cards) and parent home (a card per child).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, PortalResults $portal, CurrentTerm $currentTerm, ImageStore $images): View
    {
        $user = $request->user();
        $sessionId = $currentTerm->session()?->id;

        $children = $portal->students($user)->map(function ($student) use ($portal, $sessionId, $images): array {
            $enrollment = Enrollment::query()->with('schoolClass')->where('student_id', $student->id)->where('academic_session_id', $sessionId)->first();
            $results = $portal->resultsFor($student);

            return [
                'student' => $student,
                'photo' => $images->dataUri($student->photo_path),
                'class' => $enrollment?->schoolClass?->name,
                'results' => $results,
                'latest' => $results->firstWhere('visible', true),
                'hidden' => $results->where('visible', false)->count(),
            ];
        });

        return view('portal.dashboard', [
            'isParent' => $user->hasRole(Role::Parent),
            'children' => $children,
            'term' => $currentTerm->term(),
        ]);
    }
}
