@extends('layouts.site')

@section('description', config('school.name').': '.config('school.motto').'. Nursery, Primary, Junior and Senior Secondary education in Badagry, Lagos.')

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-900">
        <img src="{{ asset('images/slides/slide1.jpg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-35">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:py-28">
            <p class="text-sm font-semibold uppercase tracking-widest text-sky-brand">{{ config('school.motto') }}</p>
            <h1 class="mt-3 max-w-2xl text-3xl font-bold leading-tight text-white sm:text-5xl">{{ config('school.name') }}</h1>
            <p class="mt-4 max-w-xl text-base text-brand-100 sm:text-lg">Nursery, Primary, Junior and Senior Secondary education in Badagry, Lagos.</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('site.admissions') }}" class="inline-flex h-12 items-center justify-center rounded-lg bg-white px-6 font-semibold text-brand-800 shadow hover:bg-brand-50">Apply for admission</a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex h-12 items-center justify-center rounded-lg border border-white/40 px-6 font-semibold text-white hover:bg-white/10">
                    {{ auth()->check() ? 'Go to portal' : 'Student / Parent Login' }}
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14">
        <h2 class="text-2xl font-bold text-slate-900">Our sections</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Nursery' => 'Play-based early years that build confidence and curiosity.', 'Primary' => 'Strong foundations in reading, number work and character.', 'Junior Secondary' => 'JSS 1 to 3: a broad curriculum and good study habits.', 'Senior Secondary' => 'SSS 1 to 3: subject choices and preparation for external exams.'] as $name => $blurb)
                <div class="rounded-xl border border-slate-200 p-5">
                    <p class="font-semibold text-brand-800">{{ $name }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $blurb }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-14">
            <h2 class="text-2xl font-bold text-slate-900">Why families choose us</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-3">
                @foreach (['Caring teachers' => 'Every child is known by name, and parents are kept informed.', 'Clear progress' => 'Parents and students see termly results online as soon as they are ready.', 'Values first' => 'We build discipline, honesty and respect alongside academics.'] as $title => $text)
                    <div>
                        <h3 class="font-semibold text-slate-900">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14">
        <div class="flex flex-col items-start justify-between gap-4 rounded-2xl bg-brand-800 p-8 text-white sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-bold">Visit us or send an enquiry</h2>
                <p class="mt-1 text-sm text-brand-100">{{ config('school.address') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('site.admissions') }}#enquire" class="inline-flex h-11 items-center rounded-lg bg-white px-5 font-semibold text-brand-800 hover:bg-brand-50">Enquire now</a>
                @if (! empty(config('school.phones')[0] ?? null))
                    <a href="tel:{{ config('school.phones')[0] }}" class="inline-flex h-11 items-center rounded-lg border border-white/40 px-5 font-semibold hover:bg-white/10">Call {{ config('school.phones')[0] }}</a>
                @endif
            </div>
        </div>
    </section>
@endsection
