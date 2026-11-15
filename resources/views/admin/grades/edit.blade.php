@extends('layouts.app')

@section('title', 'Grading scale')
@section('heading', 'Settings')

@php
    $rows = old('rows', $grades->map(fn ($grade) => [
        'min_score' => $grade->min_score,
        'max_score' => $grade->max_score,
        'grade' => $grade->grade,
        'remark' => $grade->remark,
    ])->values()->all());
@endphp

@section('content')
    <x-settings-nav />

    <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Scale">
        <a href="{{ route('admin.settings.grades.edit') }}"
           @class(['inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => ! $section, 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $section])>
            School-wide
        </a>
        @foreach ($sections as $option)
            <a href="{{ route('admin.settings.grades.edit', ['section' => $option->id]) }}"
               @class(['inline-flex min-h-10 items-center gap-1.5 rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => $section?->is($option), 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => ! $section?->is($option)])>
                {{ $option->name }}
                @if ($sectionsWithOwnScale->contains($option->id))
                    <span class="size-1.5 rounded-full bg-sky-brand" title="Has its own scale"></span>
                @endif
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.settings.grades.update') }}" x-data="{ rows: @js($rows) }">
        @csrf
        @method('PUT')
        <input type="hidden" name="section_id" value="{{ $section?->id }}">

        <x-card :title="$section ? $section->name.' scale' : 'School-wide scale'"
                :description="$section
                    ? 'Leave this empty to use the school-wide scale. Add grades to give '.$section->name.' its own scale.'
                    : 'Used by every section that has no scale of its own. A total gets the grade whose range it falls in; a total between two ranges (e.g. 89.5) gets the lower grade.'">

            @if ($errors->any())
                <ul class="mb-4 list-inside list-disc rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach (collect($errors->all())->unique() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="hidden grid-cols-[6rem_6rem_6rem_1fr_2.75rem] gap-3 px-1 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:grid">
                <span>From</span><span>To</span><span>Grade</span><span>Remark</span><span></span>
            </div>

            <div class="flex flex-col gap-3">
                <template x-for="(row, i) in rows" :key="i">
                    <div class="grid grid-cols-3 gap-2 rounded-lg border border-slate-200 p-3 lg:grid-cols-[6rem_6rem_6rem_1fr_2.75rem] lg:gap-3 lg:border-0 lg:p-0">
                        <label class="text-xs text-slate-500 lg:sr-only">From</label>
                        <label class="text-xs text-slate-500 lg:sr-only">To</label>
                        <label class="text-xs text-slate-500 lg:sr-only">Grade</label>
                        <input type="number" step="0.01" min="0" max="100" inputmode="decimal" x-model="row.min_score" :name="`rows[${i}][min_score]`" required aria-label="From"
                               class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm lg:order-none">
                        <input type="number" step="0.01" min="0" max="100" inputmode="decimal" x-model="row.max_score" :name="`rows[${i}][max_score]`" required aria-label="To"
                               class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                        <input type="text" maxlength="5" x-model="row.grade" :name="`rows[${i}][grade]`" required aria-label="Grade"
                               class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base uppercase focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                        <input type="text" maxlength="50" x-model="row.remark" :name="`rows[${i}][remark]`" required aria-label="Remark" placeholder="Remark"
                               class="col-span-2 h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm lg:col-span-1">
                        <button type="button" x-on:click="rows.splice(i, 1)" class="grid h-11 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove grade">
                            <x-icon name="x-mark" />
                        </button>
                    </div>
                </template>
            </div>

            <p x-show="rows.length === 0" x-cloak class="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                {{ $section ? 'Using the school-wide scale.' : 'No grades yet.' }}
            </p>

            <x-button type="button" variant="secondary" class="mt-4"
                      x-on:click="rows.push({ min_score: '', max_score: '', grade: '', remark: '' })">Add grade</x-button>
        </x-card>

        <div class="mt-5">
            <x-button>Save scale</x-button>
        </div>
    </form>
@endsection
