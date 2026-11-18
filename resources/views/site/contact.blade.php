@extends('layouts.site')

@section('title', 'Contact')
@section('description', 'Get in touch with '.config('school.name').'. Find our Badagry address, call the school, arrange a visit or send a message.')

@section('content')
    <x-site.page-header eyebrow="Contact" title="Good things start with a conversation." intro="A question about admissions, a school visit or something else? We’d love to hear from you. Let’s find the answer together." image="images/slides/slide1.jpg" :image-alt="config('school.short_name').' school entrance in Badagry, Lagos'" />

    <div class="site-shell site-section grid items-start gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
        <section aria-labelledby="contact-details-title">
            <p class="site-eyebrow">We’re here to help</p>
            <h2 id="contact-details-title" class="site-display mt-5 text-4xl sm:text-5xl">Let’s connect.</h2>
            <p class="mt-5 max-w-md text-sm leading-7 text-slate-600">Choose whatever works best for you. Call us directly, drop us an email or leave a message for our team.</p>

            <dl class="mt-8 divide-y divide-brand-950/10 border-y border-brand-950/10">
                <div class="flex gap-4 py-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#e7edf4] text-brand-700"><x-icon name="building-library" class="size-5" /></span>
                    <div><dt class="text-sm font-semibold">Find our school</dt><dd class="mt-2 max-w-sm text-sm leading-7 text-slate-600">{{ config('school.address') }}</dd></div>
                </div>
                <div class="flex gap-4 py-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#e7edf4] text-brand-700"><x-icon name="user-group" class="size-5" /></span>
                    <div><dt class="text-sm font-semibold">Talk to our team</dt><dd class="mt-1 flex flex-wrap gap-x-5">
                        @foreach (config('school.phones', []) as $phone)
                            <a href="tel:{{ $phone }}" class="inline-flex min-h-11 items-center text-sm text-brand-800 underline-offset-4 hover:underline">{{ $phone }}</a>
                        @endforeach
                    </dd></div>
                </div>
                @if (config('school.email'))
                    <div class="flex gap-4 py-6">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#e7edf4] text-brand-700"><x-icon name="inbox" class="size-5" /></span>
                        <div class="min-w-0"><dt class="text-sm font-semibold">Write to us</dt><dd><a href="mailto:{{ config('school.email') }}" class="inline-flex min-h-11 items-center break-all text-sm text-brand-800 underline-offset-4 hover:underline">{{ config('school.email') }}</a></dd></div>
                    </div>
                @endif
            </dl>
            <div class="mt-7 flex items-start gap-4 rounded-xl bg-[#eaf0f5] p-5">
                <x-icon name="academic-cap" class="mt-1 size-6 text-brand-700" />
                <div><h3 class="text-sm font-semibold">Thinking of joining us?</h3><p class="mt-2 text-sm leading-7 text-slate-600">Tell us about your child through our admission enquiry form.</p><a href="{{ route('site.admissions') }}#enquire" class="site-text-link mt-2">Explore admissions <x-icon name="arrow-left" class="size-4 rotate-180" /></a></div>
            </div>
        </section>

        <section id="message" aria-labelledby="message-title" class="scroll-mt-28 rounded-2xl border border-brand-950/10 bg-white p-6 shadow-[0_12px_48px_-24px_rgba(19,20,59,0.2)] sm:p-8">
            <span class="inline-flex rounded-full bg-brand-50 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-widest text-brand-700">Say hello</span>
            <h2 id="message-title" class="site-display mt-5 text-3xl sm:text-4xl">What’s on your mind?</h2>
            <p class="mb-7 mt-3 text-sm leading-7 text-slate-600">Send us a message and we’ll get back to you using the contact details you share.</p>
            <x-flash />
            @include('site._enquiry-form', ['type' => 'contact'])
        </section>
    </div>

    <section class="site-shell pb-16 sm:pb-20 lg:pb-24" aria-labelledby="visit-title">
        <div class="overflow-hidden rounded-2xl border border-brand-950/10 bg-white">
            <div class="flex flex-col justify-between gap-5 p-6 sm:flex-row sm:items-center sm:p-8">
                <div><p class="site-eyebrow">Find your way here</p><h2 id="visit-title" class="site-display mt-3 text-3xl sm:text-4xl">We look forward to welcoming you.</h2><p class="mt-3 text-sm leading-7 text-slate-600">Please contact us to arrange your visit before setting off.</p></div>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('school.address')) }}" target="_blank" rel="noopener noreferrer" class="site-button shrink-0 self-start sm:self-center">Get directions <x-icon name="arrow-left" class="size-4 rotate-135" /><span class="sr-only"> (opens a new tab)</span></a>
            </div>
            <iframe title="Map showing the location of {{ config('school.name') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q={{ urlencode(config('school.address')) }}&output=embed" class="h-80 w-full border-0 bg-slate-100 sm:h-96"></iframe>
        </div>
    </section>
@endsection
