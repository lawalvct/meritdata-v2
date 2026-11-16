@extends('layouts.site')

@section('title', 'About us')
@section('description', 'About '.config('school.name').': our approach, mission and values.')

@section('content')
    <section class="bg-brand-900 py-14 text-white">
        <div class="mx-auto max-w-6xl px-4">
            <h1 class="text-3xl font-bold">About {{ config('school.name') }}</h1>
            <p class="mt-2 max-w-2xl text-brand-100">{{ config('school.motto') }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <section>
                <h2 class="text-xl font-bold text-slate-900">Who we are</h2>
                <p class="mt-2 text-slate-600">{{ config('school.name') }} is a school in Badagry, Lagos offering Nursery, Primary, Junior Secondary and Senior Secondary education. We work closely with parents so that every child is known, supported and challenged.</p>
            </section>
            <section class="grid gap-6 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 p-5">
                    <h2 class="font-bold text-brand-800">Our mission</h2>
                    <p class="mt-2 text-sm text-slate-600">To give every child a sound education and strong character, preparing them for the next stage of life.</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-5">
                    <h2 class="font-bold text-brand-800">Our vision</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ config('school.motto') }}: graduates who are proud of their school and make a lasting difference.</p>
                </div>
            </section>
            <section>
                <h2 class="text-xl font-bold text-slate-900">What we value</h2>
                <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach (['Discipline' => 'Order and respect make learning possible.', 'Honesty' => 'We teach children to do the right thing when no one is watching.', 'Excellence' => 'We encourage every child to do their best.', 'Partnership' => 'Parents and teachers work as a team.'] as $title => $text)
                        <li class="rounded-lg bg-slate-50 p-4"><p class="font-semibold text-slate-900">{{ $title }}</p><p class="text-sm text-slate-600">{{ $text }}</p></li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="space-y-4">
            <img src="{{ asset('images/slides/slide2.jpg') }}" alt="The school building" class="w-full rounded-xl object-cover" loading="lazy">
            <div class="rounded-xl border border-slate-200 p-5 text-sm">
                <h2 class="font-bold text-slate-900">Find us</h2>
                <p class="mt-2 text-slate-600">{{ config('school.address') }}</p>
                <a href="{{ route('site.contact') }}" class="mt-3 inline-flex min-h-10 items-center font-semibold text-brand-700">Contact details →</a>
            </div>
        </aside>
    </div>
@endsection
