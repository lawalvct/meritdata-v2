<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        return view('admin.subjects.index', [
            'subjects' => Subject::query()->withCount('classSubjects')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.subjects.form', ['subject' => new Subject(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $subject = Subject::query()->create($this->validated($request));

        return redirect()->route('admin.subjects.index')->with('status', "{$subject->name} added.");
    }

    public function edit(Subject $subject): View
    {
        return view('admin.subjects.form', ['subject' => $subject]);
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $subject->update($this->validated($request, $subject));

        return redirect()->route('admin.subjects.index')->with('status', "{$subject->name} saved.");
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->classSubjects()->exists()) {
            return back()->with('error', "{$subject->name} is offered by some classes. Remove it from those classes first, or mark it inactive.");
        }

        $subject->delete();

        return redirect()->route('admin.subjects.index')->with('status', "{$subject->name} deleted.");
    }

    /**
     * @return array{name: string, code: string, is_active: bool}
     */
    private function validated(Request $request, ?Subject $subject = null): array
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('subjects')->ignore($subject)],
            'code' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('subjects')->ignore($subject)],
        ]);

        return [...$validated, 'is_active' => $request->boolean('is_active')];
    }
}
