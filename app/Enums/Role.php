<?php

namespace App\Enums;

use Illuminate\Support\Facades\Route;

/**
 * The five fixed user roles (REBUILD_PLAN §4).
 */
enum Role: string
{
    case Director = 'director';
    case Admin = 'admin';
    case Staff = 'staff';
    case Student = 'student';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::Director => 'Director',
            self::Admin => 'Admin',
            self::Staff => 'Staff',
            self::Student => 'Student',
            self::Parent => 'Parent',
        };
    }

    /**
     * Whether the role can manage the school (settings, people, results).
     */
    public function isAdministrator(): bool
    {
        return $this === self::Director || $this === self::Admin;
    }

    /**
     * Route name of the role's home screen.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Director, self::Admin => 'admin.dashboard',
            self::Staff => 'staff.dashboard',
            self::Student, self::Parent => 'portal.dashboard',
        };
    }

    /**
     * The role's navigation (REBUILD_PLAN §8.2). Items marked `tab` are bottom tabs on phones;
     * the rest go in the "More" sheet. Items whose route does not exist yet are left out,
     * so menus fill in as each build phase adds its routes.
     *
     * @return array{tabs: list<array{label: string, route: string, icon: string, active: string}>, more: list<array{label: string, route: string, icon: string, active: string}>, hasMoreTab: bool}
     */
    public function navigation(): array
    {
        $items = collect($this->navigationItems());

        $available = $items
            ->filter(fn (array $item): bool => Route::has($item['route']))
            ->map(fn (array $item): array => [
                'label' => $item['label'],
                'route' => $item['route'],
                'icon' => $item['icon'],
                'active' => $item['active'] ?? $item['route'],
            ]);

        return [
            'tabs' => $available->filter(fn (array $item, int $key): bool => $items[$key]['tab'])->values()->all(),
            'more' => $available->reject(fn (array $item, int $key): bool => $items[$key]['tab'])->values()->all(),
            'hasMoreTab' => $items->contains(fn (array $item): bool => ! $item['tab']),
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon: string, tab: bool, active?: string}>
     */
    private function navigationItems(): array
    {
        return match ($this) {
            self::Director, self::Admin => [
                ['label' => 'Home', 'route' => 'admin.dashboard', 'icon' => 'home', 'tab' => true],
                ['label' => 'Students', 'route' => 'admin.students.index', 'icon' => 'users', 'tab' => true, 'active' => 'admin.students.*'],
                ['label' => 'Results', 'route' => 'admin.results.index', 'icon' => 'chart-bar', 'tab' => true, 'active' => 'admin.results.*'],
                ['label' => 'Classes', 'route' => 'admin.classes.index', 'icon' => 'building-library', 'tab' => true, 'active' => 'admin.classes.*'],
                ['label' => 'Staff', 'route' => 'admin.staff.index', 'icon' => 'briefcase', 'tab' => false, 'active' => 'admin.staff.*'],
                ['label' => 'Subjects', 'route' => 'admin.subjects.index', 'icon' => 'book-open', 'tab' => false, 'active' => 'admin.subjects.*'],
                ['label' => 'Score entry', 'route' => 'staff.subjects.index', 'icon' => 'clipboard-document-list', 'tab' => false, 'active' => 'staff.subjects.*'],
                ['label' => 'Sessions & terms', 'route' => 'admin.sessions.index', 'icon' => 'calendar-days', 'tab' => false, 'active' => 'admin.sessions.*'],
                ['label' => 'Score formulas', 'route' => 'admin.schemes.index', 'icon' => 'calculator', 'tab' => false, 'active' => 'admin.schemes.*'],
                ['label' => 'Promotion', 'route' => 'admin.promotion.index', 'icon' => 'arrow-trending-up', 'tab' => false, 'active' => 'admin.promotion.*'],
                ['label' => 'Settings', 'route' => 'admin.settings.edit', 'icon' => 'cog-6-tooth', 'tab' => false, 'active' => 'admin.settings.*'],
                ['label' => 'Enquiries', 'route' => 'admin.enquiries.index', 'icon' => 'inbox', 'tab' => false, 'active' => 'admin.enquiries.*'],
            ],
            self::Staff => [
                ['label' => 'Home', 'route' => 'staff.dashboard', 'icon' => 'home', 'tab' => true],
                ['label' => 'My Subjects', 'route' => 'staff.subjects.index', 'icon' => 'book-open', 'tab' => true, 'active' => 'staff.subjects.*'],
                ['label' => 'My Class', 'route' => 'staff.my-class.edit', 'icon' => 'user-group', 'tab' => true, 'active' => 'staff.my-class.*'],
                ['label' => 'Profile', 'route' => 'profile.edit', 'icon' => 'user-circle', 'tab' => true],
            ],
            self::Student => [
                ['label' => 'Home', 'route' => 'portal.dashboard', 'icon' => 'home', 'tab' => true],
                ['label' => 'Results', 'route' => 'portal.results.index', 'icon' => 'document-chart-bar', 'tab' => true, 'active' => 'portal.results.*'],
                ['label' => 'Profile', 'route' => 'profile.edit', 'icon' => 'user-circle', 'tab' => true],
            ],
            self::Parent => [
                ['label' => 'Children', 'route' => 'portal.dashboard', 'icon' => 'user-group', 'tab' => true],
                ['label' => 'Results', 'route' => 'portal.results.index', 'icon' => 'document-chart-bar', 'tab' => true, 'active' => 'portal.results.*'],
                ['label' => 'Profile', 'route' => 'profile.edit', 'icon' => 'user-circle', 'tab' => true],
            ],
        };
    }
}
