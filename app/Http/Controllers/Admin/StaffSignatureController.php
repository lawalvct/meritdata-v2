<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * An admin uploads or clears a staff member's signature (staff do their own from their profile).
 */
class StaffSignatureController extends Controller
{
    public function update(Request $request, Staff $staff, ImageStore $images): RedirectResponse
    {
        $staff->update(['signature_path' => $images->storeSignatureFromRequest($request, $staff->signature_path)]);

        return back()->with('status', "Signature saved for {$staff->user->name}.");
    }

    public function destroy(Staff $staff, ImageStore $images): RedirectResponse
    {
        $images->delete($staff->signature_path);
        $staff->update(['signature_path' => null]);

        return back()->with('status', 'Signature removed.');
    }
}
