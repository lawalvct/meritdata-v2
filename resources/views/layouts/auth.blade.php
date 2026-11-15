{{-- Centred card layout for sign-in and the forced password change. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head')
    <title>@hasSection('title')@yield('title') · @endif{{ config('school.name') }}</title>
    <meta name="robots" content="noindex">
</head>
<body class="min-h-full bg-gradient-to-b from-brand-800 via-brand-700 to-brand-900 font-sans text-slate-800 antialiased">
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('site.home') }}" class="mb-6 flex flex-col items-center text-center">
            <img src="{{ asset(config('school.logo')) }}" alt="" class="size-20 rounded-full bg-white p-1 shadow-lg">
            <span class="mt-3 text-lg font-bold text-white">{{ config('school.name') }}</span>
            <span class="text-sm italic text-sky-brand">{{ config('school.motto') }}</span>
        </a>

        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl sm:p-8">
            <x-flash />
            @yield('content')
        </div>

        @hasSection('below')
            <div class="mt-6 text-center text-sm text-brand-100">@yield('below')</div>
        @endif
    </main>
</body>
</html>
