<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\User;
use App\Services\ImageStore;
use App\Services\PersonDeletion;
use App\Services\StudentRegistrar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class StaffController extends Controller
{
    public function index(Request $request, PersonDeletion $deletion): View
    {
        $search = trim((string) $request->query('q'));
        $staff = Staff::query()
            ->with('user')
            ->whereHas('user', fn ($query) => $query
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%"))))
            ->get();

        return view('admin.staff.index', [
            'staff' => $staff->sortBy(fn (Staff $member): string => $member->user->name)->values(),
            'deletableIds' => $deletion->eligibleIds(Staff::query()->whereKey($staff->modelKeys()), $request->user()),
            'loginSlipIds' => $staff->filter(fn (Staff $member): bool => $member->user->is_active && $this->canChange($request->user(), $member->user))
                ->pluck('id')->flip(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.form', [
            'staff' => new Staff(['staff_no' => $this->nextStaffNo()]),
            'user' => new User(['role' => Role::Staff, 'is_active' => true]),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request, ImageStore $images): RedirectResponse
    {
        $data = $this->validated($request);
        $password = StudentRegistrar::temporaryPassword();

        $staff = DB::transaction(function () use ($data, $password, $request, $images): Staff {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['staff_no'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $password,
                'role' => $data['role'],
                'is_active' => true,
                'must_change_password' => true,
            ]);

            return Staff::query()->create([
                ...collect($data)->only(['staff_no', 'title', 'gender', 'address', 'qualification', 'date_joined', 'guarantor_info'])->all(),
                'user_id' => $user->id,
                'photo_path' => $request->hasFile('photo') ? $images->storePhoto($request->file('photo'), 'photos/staff') : null,
            ]);
        });

        return redirect()->route('admin.staff.edit', $staff)
            ->with('status', "{$data['name']} added. Sign-in: {$staff->staff_no} · temporary password: {$password} (shown once, they must change it at first sign-in).");
    }

    public function edit(Staff $staff, ImageStore $images): View
    {
        $staff->load('user');

        return view('admin.staff.form', [
            'staff' => $staff,
            'user' => $staff->user,
            'roles' => $this->assignableRoles(),
            'signature' => $images->dataUri($staff->signature_path),
            'photo' => $images->dataUri($staff->photo_path),
            'subjectsTaught' => ClassSubject::query()->with(['subject', 'schoolClass'])->where('teacher_id', $staff->user_id)->get()
                ->sortBy(fn (ClassSubject $cs): string => sprintf('%03d', $cs->schoolClass->level).$cs->sort_order)->values(),
            'classesTaught' => SchoolClass::query()->where('class_teacher_id', $staff->user_id)->ordered()->get(),
            'classOptions' => SchoolClass::query()->active()->ordered()->with(['classSubjects.subject', 'classSubjects.teacher'])->get()
                ->map(fn (SchoolClass $class): array => [
                    'id' => $class->id,
                    'name' => $class->name,
                    'teacher' => $class->classTeacher?->name,
                    'subjects' => $class->classSubjects->map(fn (ClassSubject $cs): array => [
                        'id' => $cs->id,
                        'name' => $cs->subject->name,
                        'teacher' => $cs->teacher?->name,
                        'mine' => $cs->teacher_id === $staff->user_id,
                    ])->values()->all(),
                ])->all(),
        ]);
    }

    public function update(Request $request, Staff $staff, ImageStore $images): RedirectResponse
    {
        $staff = DB::transaction(function () use ($request, $staff, $images): Staff {
            $staff = Staff::query()->lockForUpdate()->findOrFail($staff->id);
            $this->authorizeChange($request, $staff);
            $data = $this->validated($request, $staff);

            $staff->user->update([
                'name' => $data['name'],
                'username' => $data['staff_no'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'] ?? $staff->user->role,
                'is_active' => $request->boolean('is_active'),
            ]);

            $staff->update([
                ...collect($data)->only(['staff_no', 'title', 'gender', 'address', 'qualification', 'date_joined', 'guarantor_info'])->all(),
                'photo_path' => $request->hasFile('photo')
                    ? $images->storePhoto($request->file('photo'), 'photos/staff', $staff->photo_path)
                    : $staff->photo_path,
            ]);

            return $staff;
        });

        return redirect()->route('admin.staff.edit', $staff)->with('status', "{$staff->user->name} saved.");
    }

    public function destroy(Request $request, Staff $staff, PersonDeletion $deletion): RedirectResponse
    {
        $name = $staff->user?->name ?? $staff->staff_no;

        if (! $deletion->delete($staff, $request->user())) {
            return redirect()->route('admin.staff.index')->with('error', "{$name} has linked records and cannot be deleted.");
        }

        return redirect()->route('admin.staff.index')->with('status', "{$name} deleted.");
    }

    /**
     * Give a staff member a new temporary password (forgotten password).
     */
    public function resetPassword(Request $request, Staff $staff): RedirectResponse
    {
        $this->authorizeChange($request, $staff);
        $password = StudentRegistrar::temporaryPassword();
        $staff->user->forceFill(['password' => $password, 'must_change_password' => true])->save();

        return back()->with('status', "New temporary password for {$staff->user->name}: {$password} (shown once).");
    }

    public function showLoginSlip(Request $request, Staff $staff): View
    {
        $user = $staff->user()->firstOrFail();
        $this->authorizeLoginSlip($request->user(), $user);

        return view('admin.staff.login-slip', ['staff' => $staff, 'user' => $user]);
    }

    public function storeLoginSlip(Request $request, Staff $staff): Response
    {
        return DB::transaction(function () use ($request, $staff): Response {
            $staff = Staff::query()->lockForUpdate()->findOrFail($staff->id);
            $user = $staff->user()->lockForUpdate()->firstOrFail();
            $this->authorizeLoginSlip($request->user(), $user);

            $password = StudentRegistrar::temporaryPassword();
            $download = Pdf::loadView('pdf.staff-login-slip', [
                'user' => $user,
                'password' => $password,
                'schoolName' => config('school.name'),
                'loginUrl' => route('login'),
            ])->setPaper('a4')->download('staff-login-'.str($staff->staff_no)->slug().'.pdf');

            if (! $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => null])->save()) {
                throw new RuntimeException('Could not save the temporary password.');
            }

            return $download->header('Cache-Control', 'private, no-store');
        });
    }

    private function authorizeLoginSlip(User $actor, User $target): void
    {
        abort_unless($this->canChange($actor, $target), 403);
        abort_unless($target->is_active, 409, 'Activate this staff account before generating a login PDF.');
    }

    /**
     * Admins cannot edit Director accounts or other admins; only a Director can.
     */
    private function authorizeChange(Request $request, Staff $staff): void
    {
        abort_unless($this->canChange($request->user(), $staff->user), 403);
    }

    private function canChange(User $actor, User $target): bool
    {
        return match ($target->role) {
            Role::Director => $actor->role === Role::Director,
            Role::Admin => $actor->role === Role::Director || $actor->is($target),
            default => true,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Staff $staff = null): array
    {
        $request->merge(['phone' => $request->filled('phone') ? StudentRegistrar::normalizePhone($request->string('phone')) : null]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'staff_no' => ['required', 'string', 'max:30', Rule::unique('staff', 'staff_no')->ignore($staff), Rule::unique('users', 'username')->ignore($staff?->user_id)],
            'role' => ['required', Rule::in(array_map(fn (Role $role): string => $role->value, $this->assignableRoles()))],
            'title' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->user_id)],
            'phone' => ['nullable', 'digits_between:10,15'],
            'address' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'date_joined' => ['nullable', 'date'],
            'guarantor_info' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    /**
     * @return list<Role>
     */
    private function assignableRoles(): array
    {
        return request()->user()->role === Role::Director
            ? [Role::Staff, Role::Admin, Role::Director]
            : [Role::Staff];
    }

    private function nextStaffNo(): string
    {
        $last = Staff::withTrashed()->pluck('staff_no')
            ->map(fn (string $no): int => (int) preg_replace('/\D+/', '', $no))
            ->max() ?? 0;

        return 'STF/'.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
