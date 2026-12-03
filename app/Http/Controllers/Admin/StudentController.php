<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\CurrentTerm;
use App\Services\ImageStore;
use App\Services\PersonDeletion;
use App\Services\StudentRegistrar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function index(Request $request, CurrentTerm $currentTerm, PersonDeletion $deletion): View
    {
        ['query' => $query, 'filters' => $filters] = $this->filtered($request, $currentTerm);
        $students = $query->paginate(25)->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'deletableIds' => $deletion->eligibleIds(Student::query()->whereKey($students->getCollection()->modelKeys()), $request->user()),
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'filters' => $filters,
        ]);
    }

    /**
     * Download the students matching the current filters (search, class, status) as an Excel file.
     */
    public function export(Request $request, CurrentTerm $currentTerm): BinaryFileResponse
    {
        ['query' => $query] = $this->filtered($request, $currentTerm);

        $path = tempnam(sys_get_temp_dir(), 'students').'.xlsx';
        $writer = SimpleExcelWriter::create($path)->noHeaderRow();
        $writer->addRow(['Admission no', 'Surname', 'First name', 'Middle name', 'Gender', 'Class', 'Status', 'Date of birth', 'Religion', 'Address', 'Parent', 'Parent phone', 'Parent email']);

        $query->with('guardians')->lazy(200)->each(function (Student $student) use ($writer): void {
            $parent = $student->guardians->firstWhere('pivot.is_primary', 1) ?? $student->guardians->first();

            $writer->addRow([
                $student->admission_no, $student->last_name, $student->first_name, $student->middle_name,
                $student->gender ? ucfirst($student->gender) : '', $student->enrollments->first()?->schoolClass->name,
                ucfirst($student->status), $student->date_of_birth?->format('Y-m-d'), $student->religion, $student->address,
                $parent?->name, $parent?->phone, $parent?->email,
            ]);
        });

        $writer->close();

        return response()->download($path, 'students-'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }

    /**
     * The student list query for the filters in the request, and the filter values for the form.
     *
     * @return array{query: Builder<Student>, filters: array{q: string, status: string, class: int|null}}
     */
    private function filtered(Request $request, CurrentTerm $currentTerm): array
    {
        $sessionId = $currentTerm->session()?->id;
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'active');
        $classId = $request->integer('class') ?: null;

        $query = Student::query()
            ->with(['enrollments' => fn ($query) => $query->where('academic_session_id', $sessionId)->with('schoolClass')])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($classId, fn ($query) => $query->whereHas('enrollments', fn ($query) => $query
                ->where('academic_session_id', $sessionId)->where('school_class_id', $classId)))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('admission_no', 'like', "%{$search}%")))
            ->orderBy('last_name')->orderBy('first_name');

        return ['query' => $query, 'filters' => ['q' => $search, 'status' => $status, 'class' => $classId]];
    }

    public function create(Request $request): View
    {
        return view('admin.students.form', [
            'student' => new Student(['status' => 'active', 'admitted_on' => today()]),
            'classId' => $request->integer('class') ?: null,
            ...$this->options(),
        ]);
    }

    public function store(Request $request, StudentRegistrar $registrar, ImageStore $images, CurrentTerm $currentTerm): RedirectResponse
    {
        abort_unless($currentTerm->exists(), 409, 'Set the active term before adding students.');

        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $images->storePhoto($request->file('photo'), 'photos/students');
        }

        ['student' => $student, 'password' => $password] = $registrar->register($data);

        return redirect()->route('admin.students.show', $student)
            ->with('status', "{$student->full_name} added. Admission no: {$student->admission_no} · temporary password: {$password} (shown once; print a login slip to hand it over).");
    }

    public function show(Student $student, CurrentTerm $currentTerm, ImageStore $images): View
    {
        $student->load(['guardians', 'enrollments.schoolClass', 'enrollments.academicSession', 'user']);
        $sessionId = $currentTerm->session()?->id;
        $current = $student->enrollments->firstWhere('academic_session_id', $sessionId);

        return view('admin.students.show', [
            'student' => $student,
            'current' => $current,
            'history' => $student->enrollments->sortByDesc(fn (Enrollment $enrollment) => $enrollment->academicSession->name),
            'electives' => $student->electives()->wherePivot('academic_session_id', $sessionId)->get(),
            'photo' => $images->dataUri($student->photo_path),
        ]);
    }

    public function edit(Student $student, CurrentTerm $currentTerm, ImageStore $images): View
    {
        $student->load('guardians');
        $enrollment = $student->enrollments()->where('academic_session_id', $currentTerm->session()?->id)->first();
        $guardian = $student->guardians->first();

        return view('admin.students.form', [
            'student' => $student,
            'classId' => $enrollment?->school_class_id,
            'guardian' => $guardian,
            'photo' => $images->dataUri($student->photo_path),
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Student $student, CurrentTerm $currentTerm, ImageStore $images, StudentRegistrar $registrar): RedirectResponse
    {
        $data = $this->validated($request, $student);

        $student = DB::transaction(function () use ($request, $student, $data, $currentTerm, $images, $registrar): Student {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);

            if ($request->hasFile('photo')) {
                $data['photo_path'] = $images->storePhoto($request->file('photo'), 'photos/students', $student->photo_path);
            }

            $student->update(collect($data)->only($student->getFillable())->except(['user_id', 'admission_no'])->all());
            $student->user->update([
                'name' => $student->full_name,
                'is_active' => $data['status'] === 'active',
            ]);

            if (($session = $currentTerm->session()) && ! empty($data['school_class_id'])) {
                Enrollment::query()->updateOrCreate(
                    ['student_id' => $student->id, 'academic_session_id' => $session->id],
                    ['school_class_id' => $data['school_class_id']],
                );
            }

            if (! empty($data['guardian_phone'])) {
                $registrar->linkGuardian($student, $data);
            }

            return $student;
        });

        return redirect()->route('admin.students.show', $student)->with('status', "{$student->full_name} saved.");
    }

    public function destroy(Request $request, Student $student, PersonDeletion $deletion): RedirectResponse
    {
        if (! $deletion->delete($student, $request->user())) {
            return redirect()->route('admin.students.index')->with('error', "{$student->full_name} has linked records and cannot be deleted.");
        }

        return redirect()->route('admin.students.index')->with('status', "{$student->full_name} deleted.");
    }

    /**
     * Give a student a new temporary password (lost slip, forgotten password).
     */
    public function resetPassword(Student $student): RedirectResponse
    {
        $password = StudentRegistrar::temporaryPassword();
        $student->user->forceFill(['password' => $password, 'must_change_password' => true])->save();

        return back()->with('status', "New temporary password for {$student->full_name}: {$password} (shown once).");
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'classes' => SchoolClass::query()->active()->ordered()->pluck('name', 'id'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Student $student = null): array
    {
        $request->merge([
            'guardian_phone' => $request->filled('guardian_phone') ? StudentRegistrar::normalizePhone($request->string('guardian_phone')) : null,
        ]);

        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'school_class_id' => ['required', Rule::exists('school_classes', 'id')->where('is_active', true)],
            'status' => [$student ? 'required' : 'nullable', Rule::in(['active', 'graduated', 'withdrawn'])],
            'admitted_on' => ['nullable', 'date'],
            'religion' => ['nullable', 'string', 'max:50'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'genotype' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string', 'max:255'],
            'state_of_origin' => ['nullable', 'string', 'max:100'],
            'lga' => ['nullable', 'string', 'max:100'],
            'guardian_name' => ['nullable', 'required_with:guardian_phone', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'digits_between:10,15'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'relationship' => ['nullable', Rule::in(['father', 'mother', 'guardian'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], ['guardian_phone' => 'parent phone']);
    }
}
