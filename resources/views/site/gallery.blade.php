@extends('layouts.site')

@section('title', 'Gallery')
@section('description', 'Photos from '.config('school.name').'.')

@section('content')
    <section class="bg-brand-900 py-14 text-white">
        <div class="mx-auto max-w-6xl px-4"><h1 class="text-3xl font-bold">Gallery</h1><p class="mt-2 text-brand-100">Life at {{ config('school.short_name') }}.</p></div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-12" x-data="{ open: null }" x-on:keydown.escape.window="open = null">
        @if ($images->isEmpty())
            <p class="text-slate-500">Photos will appear here soon.</p>
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($images as $image)
                    <li>
                        <button type="button" x-on:click="open = @js(asset($image))" class="block aspect-square w-full overflow-hidden rounded-lg bg-slate-100">
                            <img src="{{ asset($image) }}" alt="School photo {{ $loop->iteration }}" loading="lazy" class="size-full object-cover transition hover:scale-105">
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-black/80 p-4" x-on:click="open = null" role="dialog" aria-modal="true">
            <img :src="open" alt="" class="max-h-full max-w-full rounded-lg">
            <button type="button" class="absolute right-3 top-3 grid size-11 place-items-center rounded-full bg-white/10 text-white" aria-label="Close"><x-icon name="x-mark" class="size-6" /></button>
        </div>
    </div>
@endsection
