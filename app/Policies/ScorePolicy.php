<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClassSubject;
use App\Models\User;

/**
 * Who may enter scores for a class-subject: its assigned teacher, plus admins and directors.
 * (A locked class is checked separately so the teacher sees a clear message.)
 */
class ScorePolicy
{
    public function update(User $user, ClassSubject $classSubject): bool
    {
        return $user->isAdministrator()
            || ($user->hasRole(Role::Staff) && $classSubject->teacher_id === $user->id);
    }
}
