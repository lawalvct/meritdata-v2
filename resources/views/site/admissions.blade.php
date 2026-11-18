@extends('layouts.site')

@section('title', 'Admissions')
@section('description', 'Start your child’s journey at '.config('school.name').'. Explore our admission process, what to bring and send an admission enquiry.')

@section('content')
    <x-site.page-header eyebrow="Admissions" title="Their next chapter starts here." intro="A new school is a big step. We’re here to make it feel simple, personal and welcoming. We welcome your enquiries all year." image="images/slides/slide1.jpg" :image-alt="'The entrance and buildings of '.config('school.short_name').' school'" />

    <div class="site-shell site-section grid items-start gap-12 lg:grid-cols-[1fr_1.05fr] lg:gap-16">
        <div>
            <p class="site-eyebrow">Let’s take the first step</p>
            <h2 class="site-display mt-5 text-4xl sm:text-5xl">A simple path to joining us.</h2>
            <ol class="mt-9">
                @foreach (['Start a conversation' => 'Send the enquiry form or give us a call. Tell us about your child and the class you have in mind.', 'Come and meet us' => 'Visit the school, meet our staff and get a feel for where your child will learn.', 'Find the right placement' => 'Your child takes a short assessment to help us place them in the right class.', 'Make it official' => 'Complete registration and receive your child’s admission number and portal login details.'] as $title => $text)
                    <li class="relative flex gap-5 pb-8 last:pb-0">
                        @unless ($loop->last)<span aria-hidden="true" class="absolute bottom-0 left-5 top-11 w-px bg-brand-200"></span>@endunless
                        <span class="relative grid size-10 shrink-0 place-items-center rounded-full border border-brand-200 bg-[#faf9f6] text-xs font-semibold text-brand-700">0{{ $loop->iteration }}</span>
                        <div class="pt-1"><h3 class="text-base font-semibold">{{ $title }}</h3><p class="mt-2 text-sm leading-7 text-slate-600">{{ $text }}</p></div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-10 rounded-xl bg-[#eaf0f5] p-6 sm:p-7">
                <div class="flex items-center gap-3"><x-icon name="clipboard-document-list" class="size-6 text-brand-700" /><h2 class="text-base font-semibold">A little preparation goes a long way.</h2></div>
                <p class="mt-3 text-sm text-slate-600">When it’s time to register, please have these ready:</p>
                <ul class="mt-4 space-y-3 text-sm text-slate-700">
                    @foreach (['Birth certificate or age declaration', 'Recent passport photographs', 'Previous school report (for transfers)', 'Parent or guardian’s phone number'] as $item)
                        <li class="flex items-start gap-3"><x-icon name="check-circle" class="size-4 text-brand-700" />{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            @if ($phone = config('school.phones')[0] ?? null)
                <p class="mt-6 text-sm leading-7 text-slate-600">Prefer a conversation? <a href="tel:{{ $phone }}" class="inline-flex min-h-11 items-center font-semibold text-brand-800 underline underline-offset-4">Call {{ $phone }}</a></p>
            @endif
        </div>

        <section id="enquire" aria-labelledby="enquiry-title" class="scroll-mt-28 rounded-2xl border border-brand-950/10 bg-white p-6 shadow-[0_12px_48px_-24px_rgba(19,20,59,0.2)] sm:p-8">
            <span class="inline-flex rounded-full bg-brand-50 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-widest text-brand-700">Begin their journey</span>
            <h2 id="enquiry-title" class="site-display mt-5 text-3xl sm:text-4xl">Let’s get to know your child.</h2>
            <p class="mb-7 mt-3 text-sm leading-7 text-slate-600">Leave your details and our team will be in touch to help with your next steps.</p>
            <x-flash />
            @include('site._enquiry-form', ['type' => 'admission', 'classes' => $classes])
        </section>
    </div>

    <section class="border-t border-brand-950/10 bg-white">
        <div class="site-shell site-section grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
            <div><p class="site-eyebrow">A few helpful answers</p><h2 class="site-display mt-5 text-4xl sm:text-5xl">Wondering<br>about something?</h2><a href="{{ route('site.contact') }}" class="site-text-link mt-5">Talk to our team <x-icon name="arrow-left" class="size-4 rotate-180" /></a></div>
            <div>
                @foreach (['Which sections can my child join?' => 'We offer Nursery, Primary, Junior Secondary (JSS 1–3) and Senior Secondary (SSS 1–3). Let us know the class you are interested in and we’ll discuss placement with you.', 'Can we visit before making a decision?' => 'Yes. Contact us to arrange a school visit, meet our staff and see the classrooms before completing registration.', 'Can my child transfer from another school?' => 'We welcome transfer enquiries. Please bring the previous school report, and we’ll guide you through assessment and placement.', 'Where can I find the fees and other details?' => 'Send an enquiry or call the school. Our team can explain the current fees, class availability and registration requirements.'] as $question => $answer)
                    <details class="site-faq border-b border-brand-950/10 first:border-t">
                        <summary class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-5 py-5 text-sm font-semibold">{{ $question }}<x-icon name="chevron-down" class="size-4 text-brand-700 transition" /></summary>
                        <p class="pb-6 pr-7 text-sm leading-7 text-slate-600">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
