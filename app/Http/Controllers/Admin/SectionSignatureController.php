<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The head's (Principal / Head Teacher) signature for a section, printed beside the head's remark.
 */
class SectionSignatureController extends Controller
{
    public function update(Request $request, Section $section, ImageStore $images): RedirectResponse
    {
        $section->update(['head_signature_path' => $images->storeSignatureFromRequest($request, $section->head_signature_path)]);

        return back()->with('status', "Head's signature saved for {$section->name}.");
    }

    public function destroy(Section $section, ImageStore $images): RedirectResponse
    {
        $images->delete($section->head_signature_path);
        $section->update(['head_signature_path' => null]);

        return back()->with('status', "Head's signature removed.");
    }
}
