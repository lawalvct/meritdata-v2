<section {{ $attributes->class(['site-shell pb-16 sm:pb-20 lg:pb-24']) }}>
    <div class="relative overflow-hidden rounded-2xl bg-brand-800 p-7 text-white sm:p-12 lg:p-14">
        <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-44 size-[28rem] rounded-full border-[4rem] border-white/5"></div>
        <div class="relative flex flex-col justify-between gap-8 lg:flex-row lg:items-center">
            <div class="max-w-xl">
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-sky-brand">Your child’s next chapter</p>
                <h2 class="site-display mt-4 text-4xl leading-tight sm:text-5xl">Come and see the possibilities.</h2>
                <p class="mt-4 text-sm leading-7 text-white/75">Meet our teachers, explore the school and let’s talk about a bright future for your child.</p>
            </div>
            <div class="flex shrink-0 flex-col items-start gap-3">
                <a href="{{ route('site.admissions') }}#enquire" class="site-button site-button-light">Make an admission enquiry <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
                <a href="{{ route('site.contact') }}" class="inline-flex min-h-11 items-center gap-3 text-sm font-medium text-white/85 hover:text-white">Arrange a school visit <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
            </div>
        </div>
    </div>
</section>
