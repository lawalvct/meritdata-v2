<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Services\ScoreSheet;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff home: my subjects with entry progress, and the class I teach.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ScoreSheet $sheet): View
    {
        return view('staff.dashboard', [
            'cards' => $sheet->cardsFor($request->user()),
            'myClasses' => SchoolClass::query()->active()->where('class_teacher_id', $request->user()->id)->ordered()->get(),
        ]);
    }
}
