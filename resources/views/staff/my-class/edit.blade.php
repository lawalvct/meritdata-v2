@extends('layouts.app')

@section('title', 'My Class')
@section('heading', 'My Class')

@section('content')
    @if (! $class)
        <x-card><x-empty icon="user-group" title="You are not a class teacher yet">An admin assigns you to a class on its Edit page. You can then record attendance and remarks here.</x-empty></x-card>
    @else
        @if ($classes->count() > 1)
            <div class="mb-4 flex flex-wrap gap-2">
                @foreach ($classes as $option)
                    <a href="{{ route('staff.my-class.edit', ['class' => $option->id]) }}"
                       @class(['inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => $option->is($class), 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => ! $option->is($class)])>{{ $option->name }}</a>
                @endforeach
            </div>
        @endif

        <x-page-header :description="$class->name.' · '.$term->label.'. School opened '.($term->days_opened ?? '—').' days this term.'" />

        @if ($rows->isEmpty())
            <x-card><x-empty icon="users" title="No students enrolled">Enrol students in {{ $class->name }} first.</x-empty></x-card>
        @else
            <form method="POST" action="{{ route('staff.my-class.update') }}" class="pb-20 md:pb-4">
                @csrf @method('PUT')
                <input type="hidden" name="class" value="{{ $class->id }}">

                <ul class="flex flex-col gap-3">
                    @foreach ($rows as $row)
                        @php($id = $row['student']->id)
                        <li class="rounded-xl border border-slate-200 bg-white p-3 sm:grid sm:grid-cols-[minmax(0,1fr)_7rem_minmax(0,2fr)] sm:items-start sm:gap-3">
                            <p class="mb-2 truncate font-medium text-slate-900 sm:mb-0 sm:pt-2.5">{{ $loop->iteration }}. {{ $row['student']->full_name }}</p>
                            <label class="block">
                                <span class="mb-0.5 block text-[11px] font-medium text-slate-500">Days present</span>
                                <input type="number" inputmode="numeric" min="0" @if ($term->days_opened) max="{{ $term->days_opened }}" @endif
                                       name="rows[{{ $id }}][times_present]" value="{{ $row['present'] }}"
                                       class="h-11 w-full rounded-lg border px-2 text-center text-base tabular-nums sm:text-sm {{ $errors->has("rows.$id.times_present") ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                                @error("rows.$id.times_present") <span class="mt-0.5 block text-[11px] text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="mt-2 block sm:mt-0">
                                <span class="mb-0.5 block text-[11px] font-medium text-slate-500">Teacher's remark</span>
                                <input type="text" maxlength="255" name="rows[{{ $id }}][teacher_remark]" value="{{ $row['remark'] }}"
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base sm:text-sm">
                            </label>
                        </li>
                    @endforeach
                </ul>

                <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 border-t border-slate-200 bg-white/95 p-3 backdrop-blur md:sticky md:bottom-0 md:mt-4 md:rounded-xl md:border">
                    <x-button class="w-full md:w-auto">Save attendance &amp; remarks</x-button>
                </div>
            </form>
        @endif
    @endif
@endsection
