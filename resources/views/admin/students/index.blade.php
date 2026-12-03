@extends('layouts.app')

@section('title', 'Students')
@section('heading', 'Students')

@section('content')
    <x-page-header description="Classes shown are for the active session. Only students without linked records can be deleted.">
        <x-button variant="secondary" :href="route('admin.students.export', array_filter(['q' => $filters['q'], 'class' => $filters['class'], 'status' => $filters['status']]))">Export to Excel</x-button>
        <x-button variant="secondary" :href="route('admin.students.import.create')">Import CSV</x-button>
        <x-button :href="route('admin.students.create', array_filter(['class' => $filters['class']]))">Add student</x-button>
    </x-page-header>

    <form method="GET" class="mb-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_12rem_10rem_auto]">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name or admission no." aria-label="Search students"
               class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
        <select name="class" aria-label="Class" class="h-11 rounded-lg border border-slate-300 bg-white px-3 text-base sm:text-sm">
            <option value="">All classes</option>
            @foreach ($classes as $id => $name) <option value="{{ $id }}" @selected($filters['class'] === $id)>{{ $name }}</option> @endforeach
        </select>
        <select name="status" aria-label="Status" class="h-11 rounded-lg border border-slate-300 bg-white px-3 text-base sm:text-sm">
            @foreach (['active' => 'Active', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'all' => 'All'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-button variant="secondary">Filter</x-button>
    </form>

    @if ($students->isEmpty())
        <x-card><x-empty icon="users" title="No students found">Add a student, or import a class list from a CSV file.</x-empty></x-card>
    @else
        <x-table>
            <x-slot:head><th>Name</th><th>Admission no.</th><th>Class</th><th>Gender</th><th>Status</th><th></th></x-slot:head>
            @foreach ($students as $student)
                <tr>
                    <td class="cell-title"><a href="{{ route('admin.students.show', $student) }}" class="hover:text-brand-700">{{ $student->full_name }}</a></td>
                    <td data-label="Admission no."><span class="font-mono text-xs">{{ $student->admission_no }}</span></td>
                    <td data-label="Class">{{ $student->enrollments->first()?->schoolClass->name ?? '—' }}</td>
                    <td data-label="Gender">{{ ucfirst($student->gender) }}</td>
                    <td data-label="Status">
                        <x-badge :color="match ($student->status) { 'active' => 'green', 'graduated' => 'sky', default => 'gray' }">{{ ucfirst($student->status) }}</x-badge>
                    </td>
                    <td class="cell-actions">
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-button variant="secondary" :href="route('admin.students.show', $student)" class="h-9">Open</x-button>
                            @if ($deletableIds->has($student->id))
                                <form method="POST" action="{{ route('admin.students.destroy', $student) }}"
                                      x-data x-on:submit="if (! confirm(@js("Delete {$student->full_name} and their login?"))) $event.preventDefault()">
                                    @csrf
                                    @method('DELETE')
                                    <x-button variant="ghost" class="text-red-700 hover:bg-red-50 hover:text-red-800">Delete</x-button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">{{ $students->links() }}</div>
    @endif
@endsection
