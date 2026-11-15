{{--
    Portal shell for every signed-in role (REBUILD_PLAN §8.1).
    md+  : fixed left sidebar + top bar.
    < md : top app bar + fixed bottom tab bar (+ "More" sheet for admins).

    Sections: title, heading, header-actions, term-badge, content. Stack: scripts.
--}}
@php($navigation = auth()->user()->role->navigation())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head')
    <title>@hasSection('title')@yield('title') · @endif{{ config('school.short_name') }}</title>
</head>
<body class="h-full bg-slate-50 font-sans text-slate-800 antialiased">

    <x-nav.sidebar :navigation="$navigation" />

    <div class="flex min-h-full flex-col md:pl-64">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur md:h-16 md:px-6">
            <a href="{{ route('dashboard') }}" class="shrink-0 md:hidden">
                <img src="{{ asset(config('school.logo')) }}" alt="{{ config('school.short_name') }} home" class="size-9">
            </a>
            <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900 md:text-lg">
                @yield('heading', config('school.short_name'))
            </h1>

            @yield('header-actions')
            @yield('term-badge')

            <x-nav.user-menu />
        </header>

        <main class="pb-nav flex-1 md:pb-0">
            <div class="mx-auto w-full max-w-7xl px-4 py-5 md:px-6 md:py-8">
                <x-flash />
                @yield('content')
            </div>
        </main>
    </div>

    <x-nav.bottom :navigation="$navigation" />

    @if ($navigation['hasMoreTab'])
        <x-nav.more-sheet :navigation="$navigation" />
    @endif

    @stack('scripts')
</body>
</html>
