<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * School logo (public) and the optional school stamp printed on report cards (private).
 */
class BrandingController extends Controller
{
    public function update(Request $request, ImageStore $images): RedirectResponse
    {
        $request->validate([
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'stamp' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
        ], ['stamp.max' => 'The stamp must be 1 MB or smaller.']);

        if (! $request->hasFile('logo') && ! $request->hasFile('stamp')) {
            return back()->with('error', 'Choose a logo or a stamp to upload.');
        }

        $values = [];

        if ($request->hasFile('logo')) {
            $values['logo'] = $images->storeLogo($request->file('logo'), config('school.logo'));
        }

        if ($request->hasFile('stamp')) {
            $values['stamp'] = $images->storeSignature($request->file('stamp'), 'branding', config('school.stamp'));
        }

        Setting::put($values);

        return back()->with('status', 'Branding saved.');
    }

    public function destroyStamp(ImageStore $images): RedirectResponse
    {
        $images->delete(config('school.stamp'));
        Setting::put(['stamp' => null]);

        return back()->with('status', 'School stamp removed.');
    }
}
