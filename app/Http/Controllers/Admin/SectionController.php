<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Sections decide the school name and head printed on reports.
 */
class SectionController extends Controller
{
    public function index(): View
    {
        return view('admin.sections.index', [
            'sections' => Section::query()->withCount('classes')->orderBy('sort_order')->get(),
        ]);
    }

    public function edit(Section $section, ImageStore $images): View
    {
        return view('admin.sections.edit', ['section' => $section, 'signature' => $images->dataUri($section->head_signature_path)]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $section->update($request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('sections')->ignore($section)],
            'report_school_name' => ['required', 'string', 'max:255'],
            'head_title' => ['required', 'string', 'max:50'],
            'head_name' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('admin.settings.sections.index')->with('status', "{$section->name} saved.");
    }
}
