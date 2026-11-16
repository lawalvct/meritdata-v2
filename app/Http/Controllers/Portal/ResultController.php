<?php

namespace App\Http\Controllers\Portal;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Services\PortalResults;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * All term results of the student, or of each of the parent's children.
 */
class ResultController extends Controller
{
    public function index(Request $request, PortalResults $portal): View
    {
        $students = $portal->students($request->user());

        // A parent can focus on one child with ?child=; ids outside their own children are ignored.
        $focus = $students->firstWhere('id', $request->integer('child'));

        return view('portal.results.index', [
            'isParent' => $request->user()->hasRole(Role::Parent),
            'sections' => ($focus ? collect([$focus]) : $students)->map(fn ($student): array => [
                'student' => $student,
                'results' => $portal->resultsFor($student),
            ]),
            'children' => $students,
            'focus' => $focus,
        ]);
    }
}
