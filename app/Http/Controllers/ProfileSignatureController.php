<?php

namespace App\Http\Controllers;

use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Staff manage their own signature (upload or drawn), shown on the report cards of their class.
 */
class ProfileSignatureController extends Controller
{
    public function update(Request $request, ImageStore $images): RedirectResponse
    {
        $staff = $request->user()->staff;
        abort_unless($staff, 403);

        $staff->update(['signature_path' => $images->storeSignatureFromRequest($request, $staff->signature_path)]);

        return back()->with('status', 'Your signature has been saved.');
    }

    public function destroy(Request $request, ImageStore $images): RedirectResponse
    {
        $staff = $request->user()->staff;
        abort_unless($staff, 403);

        $images->delete($staff->signature_path);
        $staff->update(['signature_path' => null]);

        return back()->with('status', 'Your signature has been removed.');
    }
}
