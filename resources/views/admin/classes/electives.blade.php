@extends('layouts.app')

@section('title', $schoolClass->name.' electives')
@section('heading', $schoolClass->name.' electives')

@section('content')
    <x-page-header :back="route('admin.classes.show', $schoolClass)" :back-label="$schoolClass->name"
                   description="Tick the electives each student takes this session. Score sheets list only registered students, and a student's average counts only the subjects they take." />

    @if ($electives->isEmpty())
        <x-card><x-empty icon="book-open" title="No electives in this class">Mark a subject as Elective on the class page first.
            <x-slot:action><x-button :href="route('admin.classes.show', $schoolClass)">Open class</x-button></x-slot:action></x-empty></x-card>
    @elseif ($students->isEmpty())
        <x-card><x-empty icon="users" title="No students enrolled">Enrol students in {{ $schoolClass->name }} first.</x-empty></x-card>
    @else
        <form method="POST" action="{{ route('admin.classes.electives.update', $schoolClass) }}">
            @csrf @method('PUT')

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="sticky left-0 bg-slate-50 px-4 py-2.5 text-left">Student</th>
                            @foreach ($electives as $elective) <th class="px-3 py-2.5 text-center whitespace-nowrap">{{ $elective->subject->name }}</th> @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr class="border-t border-slate-100">
                                <td class="sticky left-0 bg-white px-4 py-1 font-medium text-slate-900 whitespace-nowrap">{{ $student->full_name }}</td>
                                @foreach ($electives as $elective)
                                    <td class="px-3 text-center">
                                        <label class="inline-flex size-11 cursor-pointer items-center justify-center">
                                            <input type="checkbox" name="registered[{{ $student->id }}][{{ $elective->subject_id }}]" value="1"
                                                   @checked(in_array($elective->subject_id, $registered[$student->id] ?? [], true)) class="size-5 accent-brand-700"
                                                   aria-label="{{ $student->full_name }}: {{ $elective->subject->name }}">
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] mt-4 md:bottom-4">
                <x-button class="w-full shadow-lg sm:w-auto">Save registration</x-button>
            </div>
        </form>
    @endif
@endsection
