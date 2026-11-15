@extends('layouts.app')

@section('title', 'Comment bank')
@section('heading', 'Settings')

@php
    $rows = old('rows', $comments->map(fn ($comment) => [
        'min_avg' => $comment->min_avg,
        'max_avg' => $comment->max_avg,
        'teacher_comment' => $comment->teacher_comment,
        'head_comment' => $comment->head_comment,
    ])->values()->all());
@endphp

@section('content')
    <x-settings-nav />

    <form method="POST" action="{{ route('admin.settings.comments.update') }}" x-data="{ rows: @js($rows) }">
        @csrf
        @method('PUT')

        <x-card title="Suggested remarks" description="Report cards start with the remark for the student's average. Class teachers and heads can change it for each student.">
            @if ($errors->any())
                <ul class="mb-4 list-inside list-disc rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach (collect($errors->all())->unique() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="flex flex-col gap-4">
                <template x-for="(row, i) in rows" :key="i">
                    <fieldset class="rounded-lg border border-slate-200 p-3 sm:p-4">
                        <legend class="sr-only">Remark range</legend>
                        <div class="flex items-end gap-2">
                            <label class="flex-1 sm:flex-none">
                                <span class="mb-1 block text-xs font-medium text-slate-500">Average from</span>
                                <input type="number" step="0.01" min="0" max="100" inputmode="decimal" x-model="row.min_avg" :name="`rows[${i}][min_avg]`" required
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:w-28 sm:text-sm">
                            </label>
                            <label class="flex-1 sm:flex-none">
                                <span class="mb-1 block text-xs font-medium text-slate-500">to</span>
                                <input type="number" step="0.01" min="0" max="100" inputmode="decimal" x-model="row.max_avg" :name="`rows[${i}][max_avg]`" required
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:w-28 sm:text-sm">
                            </label>
                            <button type="button" x-on:click="rows.splice(i, 1)" class="ml-auto grid size-11 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove range">
                                <x-icon name="x-mark" />
                            </button>
                        </div>
                        <div class="mt-3 grid gap-3 md:grid-cols-2">
                            <label>
                                <span class="mb-1 block text-xs font-medium text-slate-500">Class teacher's remark</span>
                                <textarea rows="2" maxlength="255" x-model="row.teacher_comment" :name="`rows[${i}][teacher_comment]`" required
                                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm"></textarea>
                            </label>
                            <label>
                                <span class="mb-1 block text-xs font-medium text-slate-500">Head's remark</span>
                                <textarea rows="2" maxlength="255" x-model="row.head_comment" :name="`rows[${i}][head_comment]`" required
                                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm"></textarea>
                            </label>
                        </div>
                    </fieldset>
                </template>
            </div>

            <p x-show="rows.length === 0" x-cloak class="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">No remarks yet.</p>

            <x-button type="button" variant="secondary" class="mt-4"
                      x-on:click="rows.push({ min_avg: '', max_avg: '', teacher_comment: '', head_comment: '' })">Add range</x-button>
        </x-card>

        <div class="mt-5">
            <x-button>Save comment bank</x-button>
        </div>
    </form>
@endsection
