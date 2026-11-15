{{--
    Portal shell (admin, staff, student, parent).
    md+ : fixed left sidebar + top bar.  < md : top app bar + fixed bottom tab bar.
    Phase 1 fills the `sidebar` and `bottom-nav` sections with role-based nav components.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2e3192">
    <title>@hasSection('title')@yield('title') · @endif{{ config('school.short_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('school.logo')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-800 antialiased">

    {{-- Sidebar (tablet / desktop) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-brand-800 text-brand-50 md:flex">
        <a href="{{ url('/dashboard') }}" class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
            <img src="{{ asset(config('school.logo')) }}" alt="" class="size-10 rounded-full bg-white p-0.5">
            <span class="text-sm font-semibold leading-tight">{{ config('school.name') }}</span>
        </a>
        <nav class="flex-1 overflow-y-auto px-3 py-4 text-sm">
            @yield('sidebar')
        </nav>
    </aside>

    <div class="flex min-h-full flex-col md:pl-64">

        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur md:px-6">
            <img src="{{ asset(config('school.logo')) }}" alt="" class="size-8 md:hidden">
            <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900">
                @yield('heading', config('school.short_name'))
            </h1>

            @yield('term-badge')

            @auth
                <span class="grid size-9 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800"
                      title="{{ auth()->user()->name }}">
                    {{ str(auth()->user()->name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                </span>
            @endauth
        </header>

        {{-- Page --}}
        <main class="pb-nav flex-1 md:pb-0">
            <div class="mx-auto w-full max-w-7xl px-4 py-5 md:px-6 md:py-8">
                @yield('content')
            </div>
        </main>
    </div>

    {{-- Bottom tab bar (phones) --}}
    @hasSection('bottom-nav')
        <nav class="pb-safe-area fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white md:hidden">
            <div class="mx-auto flex h-16 max-w-md items-stretch justify-around">
                @yield('bottom-nav')
            </div>
        </nav>
    @endif

    @stack('scripts')
</body>
</html>
