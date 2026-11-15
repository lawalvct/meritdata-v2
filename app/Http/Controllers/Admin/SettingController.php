<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * School details and result options.
 */
class SettingController extends Controller
{
    public function edit(ImageStore $images): View
    {
        return view('admin.settings.edit', [
            'school' => config('school'),
            'stamp' => $images->dataUri(config('school.stamp')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'short_name' => ['required', 'string', 'max:50'],
            'motto' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:150'],
            'phones' => ['nullable', 'string', 'max:200'],
            'admission_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'promotion_pass_mark' => ['required', 'numeric', 'between:0,100'],
        ], [
            'admission_prefix.regex' => 'Use letters and numbers only, e.g. MSDL.',
        ]);

        Setting::put([
            ...$validated,
            'admission_prefix' => Str::upper($validated['admission_prefix']),
            'phones' => Str::of($validated['phones'] ?? '')->explode(',')->map(fn (string $phone): string => trim($phone))->filter()->values()->all(),
            'promotion_pass_mark' => (float) $validated['promotion_pass_mark'],
            'show_position' => $request->boolean('show_position'),
        ]);

        return redirect()->route('admin.settings.edit')->with('status', 'School settings saved.');
    }
}
