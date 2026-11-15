<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Staff home. "My subjects" progress cards and the class summary arrive with Phase 4.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('staff.dashboard');
    }
}
