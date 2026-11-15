<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Services\CurrentTerm;
use App\Services\StudentRegistrar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Login slips for a class (REBUILD_PLAN §5.3). Passwords are stored hashed, so a slip can only show a
 * temporary password by creating a new one: printing resets students (and parents) who have not
 * signed in yet, and lists everyone else as "already set".
 */
class LoginSlipController extends Controller
{
    public function show(SchoolClass $schoolClass, CurrentTerm $currentTerm): View
    {
        $enrollments = $this->enrollments($schoolClass, $currentTerm);

        return view('admin.classes.slips', [
            'schoolClass' => $schoolClass,
            'total' => $enrollments->count(),
            'pending' => $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->student->user->must_change_password)->count(),
        ]);
    }

    public function store(SchoolClass $schoolClass, CurrentTerm $currentTerm): Response
    {
        $enrollments = $this->enrollments($schoolClass, $currentTerm);
        $parentPasswords = [];

        $slips = DB::transaction(function () use ($enrollments, &$parentPasswords): array {
            return $enrollments->map(function (Enrollment $enrollment) use (&$parentPasswords): array {
                $student = $enrollment->student;
                $user = $student->user;
                $password = null;

                if ($user->must_change_password) {
                    $password = StudentRegistrar::temporaryPassword();
                    $user->forceFill(['password' => $password])->save();
                }

                $parent = $student->guardians->first();
                $parentSlip = null;

                if ($parent?->user?->must_change_password) {
                    $parentPasswords[$parent->id] ??= tap(StudentRegistrar::temporaryPassword(), fn (string $new) => $parent->user->forceFill(['password' => $new])->save());
                    $parentSlip = ['username' => $parent->phone, 'password' => $parentPasswords[$parent->id]];
                } elseif ($parent) {
                    $parentSlip = ['username' => $parent->phone, 'password' => null];
                }

                return [
                    'name' => $student->full_name,
                    'admission_no' => $student->admission_no,
                    'password' => $password,
                    'parent' => $parentSlip,
                ];
            })->all();
        });

        return Pdf::loadView('pdf.login-slips', [
            'slips' => $slips,
            'class' => $schoolClass,
            'session' => $currentTerm->session(),
            'school' => config('school'),
            'loginUrl' => url('/login'),
        ])->setPaper('a4')->download('login-slips-'.str($schoolClass->name)->slug().'.pdf');
    }

    /**
     * @return Collection<int, Enrollment>
     */
    private function enrollments(SchoolClass $schoolClass, CurrentTerm $currentTerm)
    {
        return $schoolClass->enrollments()
            ->where('academic_session_id', $currentTerm->session()?->id)
            ->with(['student.user', 'student.guardians.user'])
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => $enrollment->student->status === 'active')
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name)
            ->values();
    }
}
