{{-- Left sidebar on md+ screens. $navigation comes from Role::navigation(). --}}
@props(['navigation'])

@php($user = auth()->user())

<aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-brand-800 text-brand-100 md:flex">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-4">
        <img src="{{ asset(config('school.logo')) }}" alt="" class="size-10 rounded-full bg-white p-0.5">
        <span class="text-sm font-semibold leading-tight text-white">{{ config('school.name') }}</span>
    </a>

    <nav class="flex-1 overflow-y-auto px-3 pb-4 scrollbar-thin scrollbar-track-brand-800 scrollbar-thumb-brand-300 forced-colors:scrollbar-auto" aria-label="Main">
        <ul class="flex flex-col gap-0.5">
            @foreach ($navigation['tabs'] as $item)
                <li><x-nav.sidebar-link :item="$item" /></li>
            @endforeach
        </ul>

        @if ($navigation['more'])
            <p class="mt-6 mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-brand-300">Manage</p>
            <ul class="flex flex-col gap-0.5">
                @foreach ($navigation['more'] as $item)
                    <li><x-nav.sidebar-link :item="$item" /></li>
                @endforeach
            </ul>
        @endif
    </nav>

    <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-3 px-2 py-2">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sky-brand text-sm font-semibold text-brand-900">{{ $user->initials }}</span>
            <div class="min-w-0 text-sm">
                <p class="truncate font-medium text-white">{{ $user->name }}</p>
                <p class="truncate text-xs text-brand-300">{{ $user->role->label() }}</p>
            </div>
        </div>
        @unless (collect($navigation['tabs'])->contains('route', 'profile.edit'))
            <x-nav.sidebar-link :item="['label' => 'My profile', 'route' => 'profile.edit', 'icon' => 'user-circle', 'active' => 'profile.*']" />
        @endunless
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-brand-100 transition hover:bg-white/5 hover:text-white">
                <x-icon name="arrow-right-start-on-rectangle" />
                Sign out
            </button>
        </form>
    </div>
</aside>
