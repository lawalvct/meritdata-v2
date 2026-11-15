<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

/**
 * Admin/Director home. Student, staff and results-progress figures arrive with Phases 2–5.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $accounts = User::query()
            ->where('is_active', true)
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.dashboard', [
            'accountCounts' => collect(Role::cases())
                ->mapWithKeys(fn (Role $role): array => [$role->label() => (int) ($accounts[$role->value] ?? 0)]),
        ]);
    }
}
