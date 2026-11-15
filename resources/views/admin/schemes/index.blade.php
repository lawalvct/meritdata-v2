@extends('layouts.app')

@section('title', 'Score formulas')
@section('heading', 'Score formulas')

@section('content')
    <x-page-header description="How CA and exam scores add up to a subject total out of 100. One formula is the school default; any class can use another.">
        <x-button :href="route('admin.schemes.create')">New formula</x-button>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-2">
        @foreach ($schemes as $scheme)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-slate-900">
                            {{ $scheme->name }}
                            @if ($scheme->isDefault())
                                <x-badge color="brand" class="ml-1 align-middle">School default</x-badge>
                            @endif
                        </h2>
                        <p class="mt-0.5 text-sm text-slate-500">
                            Used by {{ trans_choice(':count active class|:count active classes', $usage[$scheme->id]) }}
                        </p>
                    </div>
                    <x-button variant="secondary" :href="route('admin.schemes.edit', $scheme)" class="h-9">Edit</x-button>
                </div>

                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($scheme->formula()->components() as $component)
                        <li class="rounded-lg bg-slate-50 px-3 py-2 text-sm ring-1 ring-slate-200">
                            <span class="font-medium text-slate-900">{{ $component['label'] }}</span>
                            <span class="text-slate-500">/{{ (float) $component['max'] }} → {{ (float) $component['weight'] }}%</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-slate-500">
                    3rd-term cumulative weights: 1st {{ $scheme->term_weights['1'] ?? 1 }} · 2nd {{ $scheme->term_weights['2'] ?? 1 }} · 3rd {{ $scheme->term_weights['3'] ?? 1 }}
                </p>

                <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-3">
                    @unless ($scheme->isDefault())
                        <details class="group rounded-lg">
                            <summary class="flex min-h-10 cursor-pointer list-none items-center gap-1 text-sm font-medium text-brand-700">
                                <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                                Make it the school default
                            </summary>
                            <form method="POST" action="{{ route('admin.schemes.default', $scheme) }}" class="mt-2 flex flex-col gap-3">
                                @csrf
                                @method('PUT')
                                <p class="text-sm text-slate-600">Every class without its own formula will use {{ $scheme->name }}.</p>
                                @include('admin.schemes._apply-to-active')
                                <div><x-button class="h-10">Make default</x-button></div>
                            </form>
                        </details>
                    @endunless

                    <details class="group rounded-lg" @if ($errors->has('section_id') && (int) old('scheme_id') === $scheme->id) open @endif>
                        <summary class="flex min-h-10 cursor-pointer list-none items-center gap-1 text-sm font-medium text-brand-700">
                            <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                            Use for all classes in a section
                        </summary>
                        <form method="POST" action="{{ route('admin.schemes.section', $scheme) }}" class="mt-2 flex flex-col gap-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="scheme_id" value="{{ $scheme->id }}">
                            <x-form.select name="section_id" :id="'section_for_'.$scheme->id" label="Section" :options="$sections" placeholder="Choose a section…" />
                            @include('admin.schemes._apply-to-active')
                            <div><x-button class="h-10">Apply to section</x-button></div>
                        </form>
                    </details>

                    @if (! $scheme->isDefault() && $scheme->overriding_classes_count === 0)
                        <form method="POST" action="{{ route('admin.schemes.destroy', $scheme) }}"
                              x-data x-on:submit="if (! confirm(@js("Delete {$scheme->name}? Past terms keep their copy."))) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-10 text-sm font-medium text-red-700 hover:text-red-900">Delete formula</button>
                        </form>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>
@endsection
