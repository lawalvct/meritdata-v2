<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PersonDeletion
{
    private const array LOGIN_REFERENCES = [
        'class_subject' => ['teacher_id'],
        'school_classes' => ['class_teacher_id'],
        'class_terms' => ['class_teacher_id'],
        'scores' => ['entered_by', 'updated_by'],
        'guardians' => ['user_id'],
        'sessions' => ['user_id'],
    ];

    private const array STUDENT_REFERENCES = ['enrollments', 'guardian_student', 'student_subject', 'scores', 'term_results'];

    /**
     * @param  Builder<Student>|Builder<Staff>  $profiles
     * @return Collection<int, int>
     */
    public function eligibleIds(Builder $profiles, User $actor): Collection
    {
        return $this->eligible($profiles, $actor)->pluck('id')->flip();
    }

    public function delete(Student|Staff $profile, User $actor): bool
    {
        return DB::transaction(function () use ($profile, $actor): bool {
            $profile = $profile->newQuery()->lockForUpdate()->findOrFail($profile->id);
            $user = $profile->user()->lockForUpdate()->firstOrFail();

            abort_unless(! $actor->is($user) && in_array($user->role, $this->deletableRoles($profile, $actor), true), 403);

            if (! $this->eligible($profile->newQuery()->whereKey($profile->id), $actor)->exists()) {
                return false;
            }

            if (! $profile->delete() || ! $user->delete()) {
                throw new RuntimeException('Could not delete both the profile and its login.');
            }

            return true;
        }, attempts: 3);
    }

    /**
     * Check raw references so links hidden by model scopes still protect the account.
     *
     * @template T of Student|Staff
     *
     * @param  Builder<T>  $profiles
     * @return Builder<T>
     */
    private function eligible(Builder $profiles, User $actor): Builder
    {
        $profile = $profiles->getModel();
        $roles = $this->deletableRoles($profile, $actor);
        $otherProfile = $profile instanceof Student ? 'staff' : 'students';

        $profiles->whereHas('user', fn (Builder $users) => $users
            ->whereKeyNot($actor->id)
            ->whereIn('role', $roles)
            ->whereNotExists(fn (QueryBuilder $tokens) => $tokens->from('password_reset_tokens')
                ->whereColumn('password_reset_tokens.email', 'users.email')));

        foreach ([...self::LOGIN_REFERENCES, $otherProfile => ['user_id']] as $table => $columns) {
            foreach ($columns as $column) {
                $profiles->whereNotExists(fn (QueryBuilder $references) => $references->from($table)
                    ->whereColumn("{$table}.{$column}", $profile->qualifyColumn('user_id')));
            }
        }

        if ($profile instanceof Student) {
            foreach (self::STUDENT_REFERENCES as $table) {
                $profiles->whereNotExists(fn (QueryBuilder $references) => $references->from($table)
                    ->whereColumn("{$table}.student_id", $profile->getQualifiedKeyName()));
            }
        }

        return $profiles;
    }

    /**
     * @return list<Role>
     */
    private function deletableRoles(Student|Staff $profile, User $actor): array
    {
        if (! $actor->isAdministrator()) {
            return [];
        }

        if ($profile instanceof Student) {
            return [Role::Student];
        }

        return $actor->role === Role::Director ? [Role::Staff, Role::Admin, Role::Director] : [Role::Staff];
    }
}
