@extends('layouts.site')

@section('description', config('school.name').': '.config('school.motto').'. A caring school community for Nursery, Primary, Junior and Senior Secondary education in Badagry, Lagos.')

@section('content')
    <section class="overflow-hidden">
        <div class="site-shell grid items-center gap-12 py-12 sm:py-16 lg:grid-cols-2 lg:gap-10 lg:py-20">
            <div>
                <p class="site-eyebrow">Welcome to {{ config('school.short_name') }}</p>
                <h1 class="site-display mt-6 text-[3.4rem] leading-[1.04] sm:text-7xl lg:text-[4.75rem]">A bright beginning.<br><span class="italic text-brand-700">A lasting legacy.</span></h1>
                <p class="mt-7 max-w-lg text-base leading-8 text-slate-600 sm:text-lg">Big dreams start with the right foundation. A place where your child is known, their curiosity is encouraged, and their future matters.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('site.admissions') }}" class="site-button">Explore admissions <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
                    <a href="{{ route('site.about') }}" class="site-button site-button-outline">Discover our school</a>
                </div>
                <div class="mt-10 flex items-center gap-4 border-t border-brand-950/10 pt-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#e7edf4] text-brand-800"><x-icon name="academic-cap" class="size-6" /></span>
                    <p class="text-sm leading-6 text-slate-600"><span class="block font-semibold text-brand-950">Growing together, every step of the way.</span>Nursery &middot; Primary &middot; Junior &amp; Senior Secondary</p>
                </div>
            </div>
            <div class="relative pb-9 pl-3 sm:pl-6 lg:pl-5">
                <div aria-hidden="true" class="absolute -right-12 -top-8 size-64 rounded-full bg-sky-brand/20"></div>
                <img src="{{ asset('images/slides/slide2.jpg') }}" alt="{{ config('school.short_name') }} students celebrating together in graduation gowns" width="960" height="432" fetchpriority="high" class="site-hero-photo relative aspect-[1.15] w-full object-cover object-[55%_center] sm:aspect-[1.3] lg:aspect-[1.06]">
                <div class="absolute bottom-0 left-0 max-w-[90%] rounded-xl bg-brand-950 px-6 py-5 text-white shadow-xl sm:px-8 sm:py-6">
                    <p class="text-[10px] font-medium uppercase tracking-[0.2em] text-sky-brand">More than a school</p>
                    <p class="site-display mt-2 text-2xl sm:text-3xl">A place to belong.</p>
                </div>
                <a href="{{ route('site.gallery') }}" aria-label="Explore school life in our gallery" class="absolute bottom-17 right-4 grid size-12 place-items-center rounded-full bg-white text-brand-900 shadow-lg transition hover:bg-sky-brand sm:right-6"><x-icon name="arrow-left" class="size-5 rotate-135" /></a>
            </div>
        </div>
    </section>

    <section class="border-y border-brand-950/10 bg-white">
        <div class="site-shell py-12 sm:py-14">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div><p class="site-eyebrow">A journey of discovery</p><h2 class="site-display mt-4 text-3xl sm:text-4xl">Room to grow. At every stage.</h2></div>
                <a href="{{ route('site.admissions') }}" class="site-text-link">Find your child’s next step <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
            </div>
            <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['Nursery' => ['Play, explore, discover.', 'A joyful start that builds curiosity, confidence and a love of learning.', '01'], 'Primary' => ['Strong roots. Bright minds.', 'A foundation in reading, numbers and the habits that make learning last.', '02'], 'Junior Secondary' => ['Discover new possibilities.', 'A broad curriculum, growing independence and good study habits in JSS 1–3.', '03'], 'Senior Secondary' => ['Ready for what’s next.', 'Focused subject choices and preparation for external exams in SSS 1–3.', '04']] as $name => [$tagline, $description, $number])
                    <a href="{{ route('site.admissions') }}#enquire" class="group border-b border-brand-950/10 py-7 sm:pr-7 lg:border-b-0 lg:pr-8 lg:not-first:border-l lg:not-first:pl-8">
                        <span class="flex items-center justify-between text-xs font-medium text-slate-400">{{ $number }} <x-icon name="arrow-left" class="size-4 rotate-180 text-brand-800 transition group-hover:translate-x-1" /></span>
                        <h3 class="mt-5 text-lg font-semibold text-brand-950">{{ $name }}</h3>
                        <p class="mt-2 text-xs font-medium text-brand-700">{{ $tagline }}</p>
                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $description }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="site-shell site-section grid items-center gap-10 lg:grid-cols-2 lg:gap-20">
        <div class="relative pb-6 pr-6">
            <img src="{{ asset('images/slides/slide1.jpg') }}" alt="The {{ config('school.short_name') }} school buildings and entrance in Badagry" width="900" height="508" loading="lazy" class="relative z-10 aspect-[1.2] w-full rounded-xl object-cover">
            <div aria-hidden="true" class="absolute inset-0 left-6 top-6 rounded-xl bg-[#e6e9f2]"></div>
        </div>
        <div>
            <p class="site-eyebrow">The {{ config('school.short_name') }} difference</p>
            <h2 class="site-display mt-5 text-4xl leading-[1.12] sm:text-5xl">An education for the mind.<br><span class="italic text-brand-700">And for life.</span></h2>
            <p class="mt-6 text-base leading-8 text-slate-600">Here in Badagry, Lagos, we bring learning and character together. We work with families to help each child grow into a confident learner and a thoughtful person.</p>
            <ul class="mt-7 divide-y divide-brand-950/10">
                @foreach (['Caring teachers' => 'A child who feels supported is a child ready to learn.', 'A partnership with parents' => 'An open conversation between home and school.', 'Character alongside knowledge' => 'Discipline, honesty and respect in everyday life.'] as $title => $text)
                    <li class="flex gap-4 py-4"><x-icon name="check-circle" class="mt-0.5 size-5 text-brand-600" /><div><h3 class="text-sm font-semibold">{{ $title }}</h3><p class="mt-1 text-sm leading-6 text-slate-600">{{ $text }}</p></div></li>
                @endforeach
            </ul>
            <a href="{{ route('site.about') }}" class="site-text-link mt-4">Get to know us <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
        </div>
    </section>

    <section class="bg-[#edf1f5]">
        <div class="site-shell site-section">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div><p class="site-eyebrow">Life beyond the classroom</p><h2 class="site-display mt-5 text-4xl sm:text-5xl">Little moments. Big memories.</h2></div>
                <a href="{{ route('site.gallery') }}" class="site-text-link">Explore the gallery <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
            </div>
            <div class="mt-9 grid gap-5 md:grid-cols-[1.4fr_1fr]">
                <a href="{{ route('site.gallery') }}" class="group relative overflow-hidden rounded-xl">
                    <img src="{{ asset('images/slides/slide3.jpg') }}" alt="Students celebrating a memorable school occasion together" width="960" height="432" loading="lazy" class="aspect-[1.6] h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-brand-950/90 to-transparent p-6 pt-20 text-white"><p class="text-xs uppercase tracking-widest text-white/70">Our community</p><h3 class="site-display mt-2 text-3xl">Together is a wonderful place.</h3></div>
                </a>
                <div class="flex flex-col justify-center rounded-xl bg-white p-7 sm:p-10">
                    <x-icon name="book-open" class="size-9 text-brand-700" />
                    <h3 class="site-display mt-6 text-3xl">Stay close to their progress.</h3>
                    <p class="mt-4 text-sm leading-7 text-slate-600">Our student and parent portal keeps termly results within reach. Follow your child’s learning journey, wherever you are.</p>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="site-text-link mt-6">{{ auth()->check() ? 'Go to portal' : 'Student / Parent Login' }} <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
                </div>
            </div>
        </div>
    </section>

    <div class="pt-16 sm:pt-20 lg:pt-24"><x-site.visit-cta /></div>
@endsection
