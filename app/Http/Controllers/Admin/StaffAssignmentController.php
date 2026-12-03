<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Services\CurrentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Assign a staff member to subjects and as a class teacher from their own page. The same
 * assignments can be made per class on the class page; both write the same columns.
 */
class StaffAssignmentController extends Controller
{
    public function storeSubject(Request $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validate(['class_subject_id' => ['required', 'exists:class_subject,id']], [
            'class_subject_id.required' => 'Choose a class and a subject.',
        ]);

        $classSubject = ClassSubject::query()->with(['subject', 'schoolClass'])->findOrFail($validated['class_subject_id']);
        $name = DB::transaction(function () use ($classSubject, $staff): string {
            $user = $staff->user()->lockForUpdate()->firstOrFail();
            $classSubject->update(['teacher_id' => $user->id]);

            return $user->name;
        });

        return back()->with('status', "{$name} now teaches {$classSubject->subject->name} in {$classSubject->schoolClass->name}.");
    }

    public function destroySubject(Staff $staff, ClassSubject $classSubject): RedirectResponse
    {
        abort_unless($classSubject->teacher_id === $staff->user_id, 404);

        $classSubject->update(['teacher_id' => null]);

        return back()->with('status', 'Subject removed from '.$staff->user->name.'.');
    }

    public function storeClass(Request $request, Staff $staff, CurrentTerm $currentTerm): RedirectResponse
    {
        $validated = $request->validate(['school_class_id' => ['required', 'exists:school_classes,id']], [
            'school_class_id.required' => 'Choose a class.',
        ]);

        $class = SchoolClass::query()->findOrFail($validated['school_class_id']);
        $name = DB::transaction(function () use ($class, $staff, $currentTerm): string {
            $user = $staff->user()->lockForUpdate()->firstOrFail();
            $class->update(['class_teacher_id' => $user->id]);

            if ($class->is_active && $currentTerm->exists()) {
                $currentTerm->classTermFor($class)->update(['class_teacher_id' => $user->id]);
            }

            return $user->name;
        });

        return back()->with('status', "{$name} is now the class teacher of {$class->name}.");
    }

    public function destroyClass(Staff $staff, SchoolClass $schoolClass, CurrentTerm $currentTerm): RedirectResponse
    {
        abort_unless($schoolClass->class_teacher_id === $staff->user_id, 404);

        $schoolClass->update(['class_teacher_id' => null]);

        if ($schoolClass->is_active && $currentTerm->exists()) {
            $currentTerm->classTermFor($schoolClass)->update(['class_teacher_id' => null]);
        }

        return back()->with('status', "{$staff->user->name} is no longer class teacher of {$schoolClass->name}.");
    }
}
