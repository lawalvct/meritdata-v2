@extends('layouts.site')

@section('title', 'Admissions')
@section('description', 'How to apply to '.config('school.name').': the admission process and an online enquiry form.')

@section('content')
    <section class="bg-brand-900 py-14 text-white">
        <div class="mx-auto max-w-6xl px-4">
            <h1 class="text-3xl font-bold">Admissions</h1>
            <p class="mt-2 max-w-2xl text-brand-100">We welcome enquiries all year. Tell us about your child and we will call you back.</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-2">
        <div>
            <h2 class="text-xl font-bold text-slate-900">How it works</h2>
            <ol class="mt-4 space-y-4">
                @foreach (['Send an enquiry' => 'Use the form, or call us.', 'Visit the school' => 'Meet our staff and see the classrooms.', 'Assessment' => 'Your child sits a short assessment for placement.', 'Registration' => 'Complete the forms and receive your child\'s admission number and login details.'] as $title => $text)
                    <li class="flex gap-4">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800">{{ $loop->iteration }}</span>
                        <div><p class="font-semibold text-slate-900">{{ $title }}</p><p class="text-sm text-slate-600">{{ $text }}</p></div>
                    </li>
                @endforeach
            </ol>

            <h2 class="mt-8 text-xl font-bold text-slate-900">What to bring</h2>
            <ul class="mt-3 list-inside list-disc space-y-1 text-slate-600">
                <li>Birth certificate or age declaration</li>
                <li>Recent passport photographs</li>
                <li>Previous school report (for transfers)</li>
                <li>Parent or guardian's phone number</li>
            </ul>
        </div>

        <div id="enquire" class="scroll-mt-24 rounded-2xl border border-slate-200 p-6 shadow-xs">
            <h2 class="text-xl font-bold text-slate-900">Admission enquiry</h2>
            <p class="mb-4 mt-1 text-sm text-slate-500">We usually reply within one working day.</p>
            <x-flash />
            @include('site._enquiry-form', ['type' => 'admission', 'classes' => $classes])
        </div>
    </div>
@endsection
