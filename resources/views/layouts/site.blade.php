{{-- Public website shell. Pages set `title` and `description` sections for SEO. --}}
@php
    $links = collect([
        'site.home' => 'Home',
        'site.about' => 'About',
        'site.admissions' => 'Admissions',
        'site.gallery' => 'Gallery',
        'site.contact' => 'Contact',
    ])->filter(fn ($label, $route) => Route::has($route));

    $portal = auth()->check()
        ? ['url' => route('dashboard'), 'label' => 'Go to portal']
        : ['url' => route('login'), 'label' => 'Student / Parent Login'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    @include('layouts.partials.head')
    <title>@hasSection('title')@yield('title') · @endif{{ config('school.name') }}</title>
    <meta name="description" content="@yield('description', config('school.name').': '.config('school.motto').'. Nursery, Primary and Secondary school in Badagry, Lagos.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('school.name') }}">
    <meta property="og:title" content="@yield('title', config('school.name'))">
    <meta property="og:description" content="@yield('description', config('school.motto'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="sitemap" type="application/xml" href="{{ route('site.sitemap') }}">
    <meta property="og:image" content="{{ asset('images/slides/slide1.jpg') }}">
</head>
<body class="flex min-h-full flex-col bg-white font-sans text-slate-800 antialiased">

    <header x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <img src="{{ asset(config('school.logo')) }}" alt="{{ config('school.name') }} logo" class="size-10 shrink-0">
                <span class="truncate text-sm font-bold leading-tight text-brand-800 sm:text-base">{{ config('school.name') }}</span>
            </a>

            <nav class="ml-auto hidden items-center gap-1 text-sm font-medium md:flex">
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}"
                       @class([
                           'rounded-md px-3 py-2 transition',
                           'bg-brand-50 text-brand-800' => request()->routeIs($route),
                           'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($route),
                       ])>{{ $label }}</a>
                @endforeach
            </nav>

            <a href="{{ $portal['url'] }}"
               class="ml-auto hidden rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-800 md:ml-2 md:inline-flex">
                {{ $portal['label'] }}
            </a>

            <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="site-menu"
                    class="ml-auto grid size-11 place-items-center rounded-lg text-slate-700 hover:bg-slate-100 md:hidden">
                <span class="sr-only">Menu</span>
                <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Mobile menu --}}
        <div id="site-menu" x-show="open" x-cloak x-transition.origin.top
             class="border-t border-slate-200 bg-white px-4 pb-4 md:hidden">
            <nav class="flex flex-col py-2 text-base font-medium">
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" class="rounded-md px-3 py-3 text-slate-700 hover:bg-slate-100">{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ $portal['url'] }}" class="flex h-12 items-center justify-center rounded-lg bg-brand-700 font-semibold text-white">
                {{ $portal['label'] }}
            </a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-brand-900 text-brand-100">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:grid-cols-2 md:grid-cols-3">
            <div>
                <div class="flex items-center gap-3">
                    <img src="{{ asset(config('school.logo')) }}" alt="" class="size-12 rounded-full bg-white p-0.5">
                    <div>
                        <p class="font-semibold text-white">{{ config('school.name') }}</p>
                        <p class="text-brand-200 italic">{{ config('school.motto') }}</p>
                    </div>
                </div>
            </div>
            <div>
                <p class="mb-2 font-semibold text-white">Visit us</p>
                <p>{{ config('school.address') }}</p>
            </div>
            <div>
                <p class="mb-2 font-semibold text-white">Contact</p>
                <ul class="space-y-1">
                    @foreach (config('school.phones') as $phone)
                        <li><a href="tel:{{ $phone }}" class="hover:text-white">{{ $phone }}</a></li>
                    @endforeach
                    <li><a href="mailto:{{ config('school.email') }}" class="hover:text-white">{{ config('school.email') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs text-brand-300">
            &copy; {{ date('Y') }} {{ config('school.name') }}
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
