<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * School sessions, each always with three terms (REBUILD_PLAN §5.2).
 */
class SessionController extends Controller
{
    public function index(CurrentTerm $currentTerm): View
    {
        return view('admin.sessions.index', [
            'sessions' => AcademicSession::query()->with('terms')->orderByDesc('name')->get(),
            'activeTerm' => $currentTerm->term(),
        ]);
    }

    public function create(): View
    {
        return view('admin.sessions.form', [
            'academicSession' => new AcademicSession(['name' => AcademicSession::suggestNextName()]),
            'terms' => collect([1, 2, 3])->mapWithKeys(fn (int $number): array => [$number => null]),
        ]);
    }

    public function store(Request $request, CurrentTerm $currentTerm): RedirectResponse
    {
        $validated = $this->validated($request);

        $session = DB::transaction(function () use ($validated): AcademicSession {
            $session = AcademicSession::query()->create($validated['session']);

            foreach ([1, 2, 3] as $number) {
                $session->terms()->create(['term' => $number, ...$validated['terms'][$number]]);
            }

            return $session;
        });

        if ($request->boolean('activate')) {
            $currentTerm->activate($session->terms()->where('term', 1)->firstOrFail());

            return redirect()->route('admin.sessions.index')->with('status', "{$session->name} created and its 1st Term is now active.");
        }

        return redirect()->route('admin.sessions.index')->with('status', "{$session->name} created with three terms.");
    }

    public function edit(AcademicSession $academicSession): View
    {
        return view('admin.sessions.form', [
            'academicSession' => $academicSession,
            'terms' => $academicSession->terms->keyBy('term'),
        ]);
    }

    public function update(Request $request, AcademicSession $academicSession): RedirectResponse
    {
        $validated = $this->validated($request, $academicSession);

        DB::transaction(function () use ($academicSession, $validated): void {
            $academicSession->update($validated['session']);

            foreach ([1, 2, 3] as $number) {
                $academicSession->terms()->updateOrCreate(['term' => $number], $validated['terms'][$number]);
            }
        });

        return redirect()->route('admin.sessions.index')->with('status', "{$academicSession->name} saved.");
    }

    /**
     * @return array{session: array<string, mixed>, terms: array<int, array<string, mixed>>}
     */
    private function validated(Request $request, ?AcademicSession $session = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('academic_sessions')->ignore($session)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
            'terms' => ['required', 'array'],
            'terms.*.starts_on' => ['nullable', 'date'],
            'terms.*.ends_on' => ['nullable', 'date', 'after_or_equal:terms.*.starts_on'],
            'terms.*.next_term_begins_on' => ['nullable', 'date'],
            'terms.*.days_opened' => ['nullable', 'integer', 'between:0,366'],
        ], [
            'name.regex' => 'Write the session as two years, e.g. 2026/2027.',
            'terms.*.ends_on.after_or_equal' => 'A term cannot end before it starts.',
        ]);

        $fields = ['starts_on', 'ends_on', 'next_term_begins_on', 'days_opened'];

        return [
            'session' => collect($validated)->only(['name', 'starts_on', 'ends_on'])->all(),
            'terms' => collect([1, 2, 3])->mapWithKeys(fn (int $number): array => [
                $number => collect($fields)->mapWithKeys(fn (string $field): array => [
                    $field => $validated['terms'][$number][$field] ?? null,
                ])->all(),
            ])->all(),
        ];
    }
}
