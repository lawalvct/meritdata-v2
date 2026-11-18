@props(['eyebrow', 'title', 'intro', 'image' => 'images/slides/slide2.jpg', 'imageAlt' => null])

<section {{ $attributes->class(['relative overflow-hidden border-b border-brand-950/10']) }}>
    <div class="site-shell grid lg:grid-cols-[1.3fr_1fr]">
        <div class="py-10 sm:py-14 lg:py-16 lg:pr-14">
            <nav aria-label="Breadcrumb" class="mb-8 flex items-center gap-3 text-xs text-slate-500">
                <a href="{{ route('site.home') }}" class="inline-flex min-h-11 items-center hover:text-brand-800">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="text-brand-800">{{ $eyebrow }}</span>
            </nav>
            <p class="site-eyebrow">{{ $eyebrow }}</p>
            <h1 class="site-display mt-5 max-w-2xl text-5xl leading-[1.08] sm:text-6xl">{{ $title }}</h1>
            <p class="mt-6 max-w-xl text-base leading-8 text-slate-600">{{ $intro }}</p>
        </div>
        <div class="relative hidden py-10 pl-4 lg:block">
            <img src="{{ asset($image) }}" alt="{{ $imageAlt ?? 'Students celebrating at '.config('school.short_name') }}" width="960" height="640" fetchpriority="high" class="h-full max-h-96 w-full rounded-[5rem_1rem_1rem_1rem] object-cover">
            <div class="absolute bottom-16 left-0 rounded-lg bg-brand-950 px-5 py-4 text-xs font-medium text-white">Learning. Growing. Belonging.</div>
        </div>
    </div>
</section>
