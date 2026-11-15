<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * `/dashboard` sends each role to its own home screen.
 */
class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        // Pass flash messages ("Your password has been changed.") through this extra hop.
        $request->session()->reflash();

        return redirect()->route($request->user()->role->homeRoute());
    }
}
