@extends('layouts.site')

@section('content')
    {{-- Hero (placeholder until the Phase 8 website build) --}}
    <section class="relative isolate overflow-hidden bg-brand-900">
        <img src="{{ asset('images/slides/slide1.jpg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-35">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:py-28">
            <p class="text-sm font-semibold uppercase tracking-widest text-sky-brand">{{ config('school.motto') }}</p>
            <h1 class="mt-3 max-w-2xl text-3xl font-bold leading-tight text-white sm:text-5xl">{{ config('school.name') }}</h1>
            <p class="mt-4 max-w-xl text-base text-brand-100 sm:text-lg">
                Nursery, Primary, Junior and Senior Secondary education in Badagry, Lagos.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                   class="inline-flex h-12 items-center justify-center rounded-lg bg-white px-6 font-semibold text-brand-800 shadow hover:bg-brand-50">
                    {{ auth()->check() ? 'Go to portal' : 'Student / Parent Login' }}
                </a>
                <a href="tel:{{ config('school.phones')[0] }}"
                   class="inline-flex h-12 items-center justify-center rounded-lg border border-white/40 px-6 font-semibold text-white hover:bg-white/10">
                    Call {{ config('school.phones')[0] }}
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14">
        <h2 class="text-2xl font-bold text-slate-900">Our sections</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Nursery' => 'Play-based early years', 'Primary' => 'Primary 1 to 6', 'Junior Secondary' => 'JSS 1 to 3', 'Senior Secondary' => 'SSS 1 to 3, with electives'] as $name => $blurb)
                <div class="rounded-xl border border-slate-200 p-5">
                    <p class="font-semibold text-brand-800">{{ $name }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $blurb }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endsection
