@extends('layouts.site')

@section('title', 'About us')
@section('description', 'Get to know '.config('school.name').' in Badagry, Lagos: our school community, mission and the values behind every lesson.')

@section('content')
    <x-site.page-header eyebrow="About us" title="Small beginnings. Limitless possibilities." intro="Every child brings something special. Our role is to help them discover it, nurture it and take it into the world." />

    <section class="site-shell site-section grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
        <div>
            <p class="site-eyebrow">Our school, our purpose</p>
            <h2 class="site-display mt-5 text-4xl leading-tight sm:text-5xl">Rooted in care.<br><span class="italic text-brand-700">Growing with purpose.</span></h2>
        </div>
        <div class="space-y-5 text-base leading-8 text-slate-600">
            <p>{{ config('school.name') }} is a school in Badagry, Lagos, offering Nursery, Primary, Junior Secondary and Senior Secondary education.</p>
            <p>We believe a sound education develops both knowledge and character. From early discoveries to preparing for life beyond secondary school, we want every child to feel known, supported and challenged.</p>
            <p>That journey works best together. We value the partnership between our teachers and families, with shared care for each child’s learning and wellbeing.</p>
        </div>
    </section>

    <section class="bg-white">
        <div class="site-shell grid lg:grid-cols-2">
            <div class="flex flex-col justify-center py-12 lg:py-16 lg:pr-16">
                <p class="site-eyebrow">What guides us</p>
                <div class="mt-8 border-b border-brand-950/10 pb-8">
                    <span class="text-xs font-medium text-slate-400">01 / OUR MISSION</span>
                    <h2 class="site-display mt-3 text-3xl sm:text-4xl">Knowledge with character.</h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600">To give every child a sound education and strong character, preparing them for the next stage of life.</p>
                </div>
                <div class="pt-8">
                    <span class="text-xs font-medium text-slate-400">02 / OUR VISION</span>
                    <h2 class="site-display mt-3 text-3xl sm:text-4xl">A legacy that lives on.</h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600">{{ config('school.motto') }}: graduates who are proud of their school and make a lasting difference.</p>
                </div>
            </div>
            <figure class="relative min-h-72 overflow-hidden lg:my-10 lg:rounded-xl">
                <img src="{{ asset('images/slides/slide3.jpg') }}" alt="{{ config('school.short_name') }} students sharing a joyful school celebration" width="960" height="432" loading="lazy" class="h-full w-full object-cover">
                <figcaption class="absolute inset-x-0 bottom-0 bg-linear-to-t from-brand-950/90 to-transparent p-7 pt-20 text-white"><p class="site-display text-3xl">{{ config('school.motto') }}</p></figcaption>
            </figure>
        </div>
    </section>

    <section class="site-shell site-section">
        <div class="max-w-2xl">
            <p class="site-eyebrow">Our everyday values</p>
            <h2 class="site-display mt-5 text-4xl sm:text-5xl">More than what we teach.<br>It’s how we grow.</h2>
        </div>
        <div class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Discipline' => ['book-open', 'The habits to thrive.', 'Order, responsibility and respect help children make the most of every learning opportunity.'], 'Honesty' => ['check-circle', 'The courage to be true.', 'We encourage children to do the right thing, even when no one is watching.'], 'Excellence' => ['academic-cap', 'The desire to do your best.', 'Every child has a different starting point. We encourage effort, growth and pride in their work.'], 'Partnership' => ['user-group', 'The strength of together.', 'Parents and teachers work as a team, with each child at the heart of the conversation.']] as $title => [$icon, $tagline, $text])
                <div class="border-t border-brand-950/15 pt-6">
                    <x-icon :name="$icon" class="size-7 text-brand-700" />
                    <h3 class="mt-5 text-lg font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $tagline }}</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <x-site.visit-cta />
@endsection
