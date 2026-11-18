{{-- Public website shell. Pages set title and description sections for SEO. --}}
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
    <title>@hasSection('title')@yield('title') &middot; @endif{{ config('school.name') }}</title>
    <meta name="description" content="@yield('description', config('school.name').': '.config('school.motto').'. Nursery, Primary and Secondary school in Badagry, Lagos.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('school.name') }}">
    <meta property="og:title" content="@yield('title', config('school.name'))">
    <meta property="og:description" content="@yield('description', config('school.motto'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/slides/slide2.jpg') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="sitemap" type="application/xml" href="{{ route('site.sitemap') }}">
</head>
<body class="site-page flex min-h-full flex-col font-sans antialiased">
    <a href="#main-content" class="fixed left-4 top-4 z-60 -translate-y-24 rounded-lg bg-brand-950 px-5 py-3 font-semibold text-white focus:translate-y-0">Skip to content</a>

    <div class="bg-brand-950 text-white/80">
        <div class="site-shell flex min-h-9 items-center justify-between gap-4 py-2 text-[11px] sm:text-xs">
            <p>{{ config('school.motto') }}</p>
            <div class="flex items-center gap-5">
                <span class="hidden sm:inline">Badagry, Lagos</span>
                @if ($phone = config('school.phones')[0] ?? null)
                    <a href="tel:{{ $phone }}" class="underline-offset-4 hover:text-white hover:underline">Call us: {{ $phone }}</a>
                @endif
            </div>
        </div>
    </div>

    <header x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="if (open) { open = false; $refs.menuToggle.focus(); }" class="sticky top-0 z-30 border-b border-brand-950/10 bg-[#faf9f6]/95 backdrop-blur-lg">
        <div class="site-shell flex min-h-22 items-center justify-between gap-6 py-3">
            <a href="{{ route('site.home') }}" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset(config('school.logo')) }}" alt="" width="56" height="56" class="size-12 shrink-0 object-contain sm:size-14">
                <span class="max-w-56 text-sm font-semibold leading-snug text-brand-950 sm:text-base">{{ config('school.name') }}</span>
            </a>

            <nav aria-label="Main navigation" class="ml-auto hidden items-center gap-1 lg:flex">
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" class="site-nav-link" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <a href="{{ $portal['url'] }}" class="site-button hidden shrink-0 px-4 text-xs lg:inline-flex">
                <x-icon name="user-circle" class="size-4" /> {{ $portal['label'] }}
            </a>

            <button type="button" x-ref="menuToggle" @click="open = !open" :aria-expanded="open" aria-controls="site-menu" aria-label="Toggle navigation" class="grid size-12 shrink-0 place-items-center rounded-lg border border-brand-950/15 text-brand-900 lg:hidden">
                <span x-show="!open"><x-icon name="bars-3" class="size-6" /></span>
                <span x-show="open" x-cloak><x-icon name="x-mark" class="size-6" /></span>
            </button>
        </div>

        <div id="site-menu" x-show="open" x-cloak x-transition.opacity class="max-h-[calc(100dvh-8rem)] overflow-y-auto border-t border-brand-950/10 bg-[#faf9f6] lg:hidden">
            <div class="site-shell pb-6">
                <nav aria-label="Mobile navigation" class="flex flex-col py-3">
                    @foreach ($links as $route => $label)
                        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif @class(['flex min-h-12 items-center justify-between border-b border-brand-950/5 py-3 text-base', 'font-semibold text-brand-800' => request()->routeIs($route), 'text-slate-600' => ! request()->routeIs($route)])>
                            {{ $label }} <x-icon name="arrow-left" class="size-4 rotate-180" />
                        </a>
                    @endforeach
                </nav>
                <a href="{{ $portal['url'] }}" class="site-button w-full">{{ $portal['label'] }} <x-icon name="user-circle" /></a>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    <footer class="bg-brand-950 text-white/65">
        <div class="site-shell grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.5fr_0.7fr_1.1fr_1fr] lg:gap-12 lg:py-18">
            <div>
                <a href="{{ route('site.home') }}" class="flex items-center gap-3 text-white">
                    <img src="{{ asset(config('school.logo')) }}" alt="" width="56" height="56" loading="lazy" class="size-14 shrink-0 rounded-xl bg-white p-1 object-contain">
                    <span class="max-w-48 text-base font-semibold leading-snug">{{ config('school.name') }}</span>
                </a>
                <p class="mt-5 max-w-72 text-sm leading-7">A caring school community. A sound education. A foundation for all your child can become.</p>
                <p class="mt-4 text-sm italic text-sky-brand">{{ config('school.motto') }}</p>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Explore</h2>
                <nav aria-label="Footer navigation" class="mt-4 flex flex-col items-start">
                    @foreach ($links as $route => $label)
                        <a href="{{ route($route) }}" class="inline-flex min-h-11 items-center text-sm transition hover:text-white">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Come say hello</h2>
                <p class="mt-5 text-sm leading-7">{{ config('school.address') }}</p>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('school.address')) }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm text-sky-brand hover:text-white">Get directions <x-icon name="arrow-left" class="size-4 rotate-135" /><span class="sr-only"> (opens a new tab)</span></a>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Let’s talk</h2>
                <ul class="mt-4 text-sm">
                    @foreach (config('school.phones', []) as $phone)
                        <li><a href="tel:{{ $phone }}" class="inline-flex min-h-11 items-center hover:text-white">{{ $phone }}</a></li>
                    @endforeach
                    @if (config('school.email'))
                        <li><a href="mailto:{{ config('school.email') }}" class="inline-flex min-h-11 items-center break-all hover:text-white">{{ config('school.email') }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="site-shell">
            <div class="flex flex-col justify-between gap-3 border-t border-white/10 py-6 text-xs sm:flex-row">
                <p>&copy; {{ date('Y') }} {{ config('school.name') }}. All rights reserved.</p>
                <a href="{{ $portal['url'] }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white">{{ $portal['label'] }} <x-icon name="arrow-left" class="size-3.5 rotate-180" /></a>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>