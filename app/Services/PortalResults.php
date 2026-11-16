<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Student;
use App\Models\TermResult;
use App\Models\User;
use App\Policies\TermResultPolicy;
use Illuminate\Support\Collection;

/**
 * What a student or parent sees in the portal (REBUILD_PLAN §5.5): the signed-in student, or the
 * parent's linked children, and each child's term results, newest first. A term result is "visible"
 * only when both the term and class switches are on (TermResultPolicy::visible).
 */
class PortalResults
{
    public function __construct(private TermResultPolicy $policy) {}

    /**
     * The students this user may see: themselves, or their linked children.
     *
     * @return Collection<int, Student>
     */
    public function students(User $user): Collection
    {
        return match ($user->role) {
            Role::Student => Student::query()->where('user_id', $user->id)->get(),
            Role::Parent => $user->guardian?->students()->where('students.status', '!=', 'withdrawn')->orderBy('students.first_name')->get() ?? collect(),
            default => collect(),
        };
    }

    /**
     * Results with at least one counted subject, newest term first.
     *
     * @return Collection<int, array{result: TermResult, visible: bool}>
     */
    public function resultsFor(Student $student): Collection
    {
        return TermResult::query()
            ->with(['term.academicSession', 'schoolClass'])
            ->where('student_id', $student->id)
            ->where('subjects_counted', '>', 0)
            ->get()
            ->sortByDesc(fn (TermResult $result): string => $result->term->academicSession->name.$result->term->term)
            ->values()
            ->map(fn (TermResult $result): array => ['result' => $result, 'visible' => $this->policy->visible($result)]);
    }
}
