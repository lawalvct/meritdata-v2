<?php

namespace App\Http\Controllers;

use App\Services\ImageStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in user's own account page. Staff also manage their own signature here.
 */
class ProfileController extends Controller
{
    public function edit(Request $request, ImageStore $images): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'staff' => $request->user()->staff,
            'signature' => $images->dataUri($request->user()->staff?->signature_path),
        ]);
    }
}
