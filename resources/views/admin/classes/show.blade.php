@extends('layouts.app')

@section('title', $schoolClass->name)
@section('heading', $schoolClass->name)

@php
    $effective = $schoolClass->effectiveScheme();
    $activeCopy = $classTerm ? new \App\Services\ScoreFormula($classTerm->scheme ?? []) : null;
@endphp

@section('content')
    <x-page-header :back="route('admin.classes.index')" back-label="Classes">
        <x-button variant="secondary" :href="route('admin.students.index', ['class' => $schoolClass->id])">Students</x-button>
        <x-button variant="secondary" :href="route('admin.classes.electives.edit', $schoolClass)">Electives</x-button>
        <x-button variant="secondary" :href="route('admin.classes.slips.show', $schoolClass)">Login slips</x-button>
        @if ($classTerm)
            <form method="POST" action="{{ route('admin.classes.lock', $schoolClass) }}">
                @csrf @method('PUT')
                <x-button variant="secondary">{{ $classTerm->scores_locked ? 'Unlock scores' : 'Lock scores' }}</x-button>
            </form>
        @endif
        <x-button variant="secondary" :href="route('admin.classes.edit', $schoolClass)">Edit class</x-button>
    </x-page-header>

    <div class="grid gap-5 xl:grid-cols-3">
        <x-card title="Details" class="xl:col-span-1">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500">Section</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $schoolClass->section->name }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500">Class teacher</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $schoolClass->classTeacher?->name ?? 'Not assigned' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500">Promotes to</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $schoolClass->nextClass?->name ?? 'Graduates' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500">Status</dt>
                    <dd>
                        @if ($schoolClass->is_active)
                            <x-badge color="green">Active</x-badge>
                        @else
                            <x-badge>Inactive</x-badge>
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm">
                <p class="font-medium text-slate-900">
                    Score formula: {{ $effective?->name ?? 'None yet' }}
                    @unless ($schoolClass->scheme)
                        <span class="font-normal text-slate-500">(school default)</span>
                    @endunless
                </p>
                @if ($effective)
                    <p class="mt-0.5 text-slate-600">{{ $effective->summary() }}</p>
                @endif

                @if ($activeCopy)
                    <p class="mt-3 border-t border-slate-200 pt-3 text-xs text-slate-500">
                        {{ $activeTerm->label }} uses:
                        <span class="text-slate-700">{{ collect($activeCopy->components())->map(fn ($c) => $c['label'].' /'.(float) $c['max'].' → '.(float) $c['weight'].'%')->implode(' · ') ?: 'no formula' }}</span>
                        @if ($classTerm->scores_locked)
                            <x-badge color="amber" class="ml-1">Scores locked</x-badge>
                        @endif
                    </p>
                @endif
            </div>
        </x-card>

        <form method="POST" action="{{ route('admin.classes.subjects.update', $schoolClass) }}" class="xl:col-span-2"
              x-data="{ showAll: {{ $offered->isEmpty() ? 'true' : 'false' }}, q: '' }">
            @csrf
            @method('PUT')

            <x-card title="Subjects and teachers" description="Electives only list the students registered for them (use the Electives button to register students).">
                <x-slot:actions>
                    <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" x-model="showAll" class="size-4 accent-brand-700">
                        Show all subjects
                    </label>
                </x-slot:actions>

                <div x-show="showAll" x-cloak class="mb-3">
                    <input type="search" x-model="q" placeholder="Find a subject…" aria-label="Find a subject"
                           class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                </div>

                <div class="hidden grid-cols-[minmax(0,1fr)_14rem_6.5rem_4.5rem] gap-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:grid">
                    <span>Subject</span><span>Teacher</span><span>Elective</span><span>Order</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($subjects as $subject)
                        @php($row = $offered->get($subject->id))
                        <div x-data="{ on: {{ $row ? 'true' : 'false' }} }"
                             x-show="(showAll || on) && (q === '' || @js(mb_strtolower($subject->name.' '.$subject->code)).includes(q.toLowerCase()))"
                             class="grid gap-2 py-3 lg:grid-cols-[minmax(0,1fr)_14rem_6.5rem_4.5rem] lg:items-center lg:gap-3">
                            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                                <input type="hidden" name="subjects[{{ $subject->id }}][offered]" value="0">
                                <input type="checkbox" name="subjects[{{ $subject->id }}][offered]" value="1" x-model="on" class="size-5 accent-brand-700">
                                <span class="min-w-0">
                                    <span class="block font-medium text-slate-900">{{ $subject->name }}</span>
                                    <span class="font-mono text-xs text-slate-500">{{ $subject->code }}@unless ($subject->is_active) · inactive @endunless</span>
                                </span>
                            </label>

                            <select name="subjects[{{ $subject->id }}][teacher_id]" x-bind:disabled="! on" aria-label="Teacher for {{ $subject->name }}"
                                    class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-base disabled:bg-slate-50 disabled:text-slate-400 focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                                <option value="">No teacher yet</option>
                                @foreach ($teachers as $teacherId => $teacherName)
                                    <option value="{{ $teacherId }}" @selected($row !== null && (int) $row->teacher_id === (int) $teacherId)>{{ $teacherName }}</option>
                                @endforeach
                            </select>

                            <div x-show="on" class="flex items-center gap-4 lg:contents">
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="hidden" name="subjects[{{ $subject->id }}][is_elective]" value="0">
                                    <input type="checkbox" name="subjects[{{ $subject->id }}][is_elective]" value="1" @checked($row?->is_elective) class="size-5 accent-brand-700">
                                    Elective
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-slate-500">
                                    <span class="lg:sr-only">Order</span>
                                    <input type="number" name="subjects[{{ $subject->id }}][sort_order]" value="{{ $row?->sort_order ?? 0 }}" min="0" max="255" inputmode="numeric"
                                           aria-label="Report order for {{ $subject->name }}"
                                           class="h-11 w-20 rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm lg:w-full">
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($subjects->isEmpty())
                    <x-empty icon="book-open" title="No subjects yet">
                        Add subjects first.
                        <x-slot:action><x-button :href="route('admin.subjects.create')">Add subject</x-button></x-slot:action>
                    </x-empty>
                @endif
            </x-card>

            <div class="sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] mt-4 md:bottom-4">
                <x-button class="w-full shadow-lg sm:w-auto">Save subjects</x-button>
            </div>
        </form>
    </div>
@endsection
