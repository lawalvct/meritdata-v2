<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClassTerm;
use App\Models\TermResult;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see a report card (REBUILD_PLAN §4, §7.3): staff of the class, admins and directors always;
 * a student or parent only for their own children, and only when both the term switch and the
 * class switch are on.
 */
class TermResultPolicy
{
    public function view(User $user, TermResult $result): Response
    {
        if ($user->isAdministrator()) {
            return Response::allow();
        }

        if ($user->hasRole(Role::Staff)) {
            return $this->teachesClass($user, $result)
                ? Response::allow()
                : Response::deny('You can only view report cards for the class you teach.');
        }

        $own = match ($user->role) {
            Role::Student => $result->student->user_id === $user->id,
            Role::Parent => $user->guardian?->students()->whereKey($result->student_id)->exists() ?? false,
            default => false,
        };

        if (! $own) {
            return Response::denyAsNotFound();
        }

        return $this->visible($result)
            ? Response::allow()
            : Response::deny('Results for this term are not available yet.');
    }

    /**
     * Visible to students and parents only when the term and the class are both switched on.
     */
    public function visible(TermResult $result): bool
    {
        $classTerm = ClassTerm::query()->where('term_id', $result->term_id)->where('school_class_id', $result->school_class_id)->first();

        return $result->term->results_visible && ($classTerm?->results_visible ?? true);
    }

    private function teachesClass(User $user, TermResult $result): bool
    {
        $classTerm = ClassTerm::query()->where('term_id', $result->term_id)->where('school_class_id', $result->school_class_id)->first();

        return $classTerm?->class_teacher_id === $user->id;
    }
}
