{{-- Tabs across the Settings area. Scrolls sideways on narrow phones. --}}
@php
    $tabs = [
        ['label' => 'School details', 'route' => 'admin.settings.edit', 'active' => 'admin.settings.edit'],
        ['label' => 'Sections', 'route' => 'admin.settings.sections.index', 'active' => 'admin.settings.sections.*'],
        ['label' => 'Grading scale', 'route' => 'admin.settings.grades.edit', 'active' => 'admin.settings.grades.*'],
        ['label' => 'Comment bank', 'route' => 'admin.settings.comments.edit', 'active' => 'admin.settings.comments.*'],
    ];
@endphp

<nav class="-mx-4 mb-5 overflow-x-auto px-4 [scrollbar-width:none] md:mx-0 md:px-0" aria-label="Settings">
    <div class="flex w-max gap-1 rounded-xl bg-slate-200/60 p-1">
        @foreach ($tabs as $tab)
            @php($active = request()->routeIs($tab['active']))
            <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
               @class([
                   'flex min-h-10 items-center rounded-lg px-3.5 text-sm font-medium whitespace-nowrap transition',
                   'bg-white text-brand-800 shadow-xs' => $active,
                   'text-slate-600 hover:text-slate-900' => ! $active,
               ])>{{ $tab['label'] }}</a>
        @endforeach
    </div>
</nav>
