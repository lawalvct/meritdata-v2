@extends('layouts.site')

@section('title', 'Gallery')
@section('description', 'A glimpse of life at '.config('school.name').'. Explore photographs from our school community.')

@section('content')
    <x-site.page-header eyebrow="Gallery" title="A glimpse into our world." intro="The faces, places and shared moments that make our school a community. Take a look around our school life." image="images/slides/slide3.jpg" image-alt="Students enjoying a school celebration together" />

    <section class="site-shell site-section" x-data="siteGallery(@js($images->map(fn ($image) => asset($image))->values()))">
        <div class="mb-8 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div><p class="site-eyebrow">Our school in pictures</p><h2 class="site-display mt-4 text-3xl sm:text-4xl">Moments worth sharing.</h2></div>
            @if ($images->isNotEmpty())<p class="text-xs leading-6 text-slate-500">{{ $images->count() }} photos &middot; Select a photo to take a closer look</p>@endif
        </div>

        @if ($images->isEmpty())
            <div class="rounded-2xl border border-dashed border-brand-200 bg-white px-6 py-16 text-center">
                <x-icon name="eye" class="mx-auto size-10 text-brand-400" />
                <h3 class="site-display mt-5 text-3xl">More memories are on their way.</h3>
                <p class="mt-3 text-sm text-slate-600">We’ll be sharing photos from our school here soon.</p>
                <a href="{{ route('site.contact') }}" class="site-text-link mt-5">Come and see us in person <x-icon name="arrow-left" class="size-4 rotate-180" /></a>
            </div>
        @else
            <ul class="columns-1 gap-5 sm:columns-2 lg:columns-3">
                @foreach ($images as $image)
                    <li class="mb-5 break-inside-avoid">
                        <button type="button" @click="show({{ $loop->index }})" aria-haspopup="dialog" aria-controls="gallery-viewer" aria-label="View school photo {{ $loop->iteration }} of {{ $images->count() }}" class="group relative block w-full overflow-hidden rounded-xl bg-slate-200 text-left">
                            <img src="{{ asset($image) }}" alt="Photo {{ $loop->iteration }} from the {{ config('school.short_name') }} school gallery" loading="lazy" @class(['w-full object-cover transition duration-500 group-hover:scale-105', 'aspect-[4/5]' => $loop->iteration % 5 === 1, 'aspect-[4/3]' => $loop->iteration % 5 !== 1])>
                            <span class="absolute inset-x-0 bottom-0 flex items-center justify-between bg-linear-to-t from-brand-950/70 to-transparent px-5 pb-4 pt-12 text-white"><span class="text-xs font-medium">School life / {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="grid size-10 place-items-center rounded-full border border-white/50 bg-white/10 backdrop-blur-sm"><x-icon name="eye" class="size-4" /></span></span>
                        </button>
                    </li>
                @endforeach
            </ul>

            <dialog id="gallery-viewer" x-ref="viewer" class="site-lightbox" aria-labelledby="gallery-viewer-title" @close="restore()" @click.self="$refs.viewer.close()" @keydown.left.prevent="previous()" @keydown.right.prevent="next()">
                <div class="flex w-full max-w-6xl flex-col items-center gap-5">
                    <div class="flex w-full items-center justify-between gap-4">
                        <div><h2 id="gallery-viewer-title" class="text-sm font-medium">{{ config('school.short_name') }} gallery</h2><p class="mt-1 text-xs text-white/60" aria-live="polite" x-text="position"></p></div>
                        <button type="button" autofocus @click="$refs.viewer.close()" aria-label="Close photo viewer" class="grid size-12 place-items-center rounded-full border border-white/25 text-white hover:bg-white/10"><x-icon name="x-mark" class="size-6" /></button>
                    </div>
                    <img :src="current" :alt="position + ' from the school gallery'" class="max-h-[72dvh] max-w-full rounded-lg object-contain">
                    <div class="flex items-center justify-center gap-6">
                        <button type="button" @click="previous()" aria-label="Previous photo" class="grid size-12 place-items-center rounded-full border border-white/25 hover:bg-white/10"><x-icon name="arrow-left" class="size-5" /></button>
                        <p class="text-xs text-white/70">Browse with the arrows</p>
                        <button type="button" @click="next()" aria-label="Next photo" class="grid size-12 place-items-center rounded-full border border-white/25 hover:bg-white/10"><x-icon name="arrow-left" class="size-5 rotate-180" /></button>
                    </div>
                </div>
            </dialog>
        @endif
    </section>

    <x-site.visit-cta />
@endsection
