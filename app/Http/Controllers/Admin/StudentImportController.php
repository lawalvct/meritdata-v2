<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CurrentTerm;
use App\Services\StudentImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV import: template download → upload → preview with row errors → confirm.
 */
class StudentImportController extends Controller
{
    public function create(CurrentTerm $currentTerm): View
    {
        return view('admin.students.import', [
            'columns' => StudentImporter::COLUMNS,
            'hasTerm' => $currentTerm->exists(),
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, StudentImporter::COLUMNS);
            fputcsv($out, ['Tolu', '', 'Adebayo', 'male', '2014-03-21', 'JSS 1', 'Funmilayo Adebayo', '08031234567', '', 'mother', 'Christianity', '12 Example Street, Badagry']);
            fclose($out);
        }, 'students-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request, StudentImporter $importer): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [
            'file.required' => 'Choose the filled-in CSV file.',
            'file.mimes' => 'Upload a .csv file (in Excel: Save As → CSV).',
        ]);

        $result = $importer->preview($request->file('file')->getRealPath());

        if ($result['missing'] !== []) {
            return back()->with('error', 'The file is missing these columns: '.implode(', ', $result['missing']).'. Download the template and keep its header row.');
        }

        if ($result['rows'] === []) {
            return back()->with('error', 'The file has no student rows.');
        }

        $token = Str::random(32);
        Cache::put("student-import.{$token}", ['user' => $request->user()->id, 'rows' => $result['rows']], now()->addHour());

        return view('admin.students.import-preview', [
            'rows' => $result['rows'],
            'token' => $token,
            'valid' => collect($result['rows'])->where('errors', [])->count(),
        ]);
    }

    public function store(Request $request, StudentImporter $importer, CurrentTerm $currentTerm): View|RedirectResponse
    {
        abort_unless($currentTerm->exists(), 409, 'Set the active term before importing students.');

        $validated = $request->validate(['token' => ['required', 'string']]);
        $payload = Cache::pull("student-import.{$validated['token']}");

        if (! $payload || $payload['user'] !== $request->user()->id) {
            return redirect()->route('admin.students.import.create')
                ->with('error', 'That import expired. Please upload the file again.');
        }

        $result = $importer->import($payload['rows']);

        $classIds = collect($payload['rows'])->where('errors', [])->pluck('data.school_class_id')->unique()->values();

        return view('admin.students.import-done', [...$result, 'classIds' => $classIds]);
    }
}
