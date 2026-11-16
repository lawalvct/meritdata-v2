<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AssessmentScheme;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\CurrentTerm;
use Illuminate\View\View;

/**
 * Admin/Director home. Student counts and the results-progress grid arrive with Phases 3–5.
 */
class DashboardController extends Controller
{
    public function __invoke(CurrentTerm $currentTerm): View
    {
        $accounts = User::query()
            ->where('is_active', true)
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $activeTerm = $currentTerm->term();

        return view('admin.dashboard', [
            'accountCounts' => collect(Role::cases())
                ->mapWithKeys(fn (Role $role): array => [$role->label() => (int) ($accounts[$role->value] ?? 0)]),
            'newEnquiries' => Enquiry::query()->unhandled()->count(),
            'recentEnquiries' => Enquiry::query()->unhandled()->latest()->take(3)->get(),
            'activeTerm' => $activeTerm,
            'nextTerm' => $activeTerm?->hasEnded() ? $activeTerm->next()?->load('academicSession') : null,
            'setup' => [
                'classes' => SchoolClass::query()->active()->count(),
                'subjects' => Subject::query()->active()->count(),
                'defaultScheme' => AssessmentScheme::default(),
            ],
        ]);
    }
}
