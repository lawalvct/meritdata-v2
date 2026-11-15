<?php

namespace App\Http\Controllers\Portal;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Student and parent home. Result cards and the parent's children arrive with Phase 6.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('portal.dashboard', [
            'isParent' => $request->user()->hasRole(Role::Parent),
        ]);
    }
}
