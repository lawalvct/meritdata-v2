@extends('layouts.app')

@section('title', 'Import finished')
@section('heading', 'Import finished')

@section('content')
    <x-card>
        <div class="flex items-start gap-3">
            <x-icon name="check-circle" class="size-7 text-green-600" />
            <div>
                <p class="font-semibold text-slate-900">{{ count($imported) }} {{ Str::plural('student', count($imported)) }} imported{{ $skipped ? ", {$skipped} skipped" : '' }}.</p>
                <p class="mt-1 text-sm text-slate-600">Each has a login (their admission number) with a temporary password. Print login slips per class to hand them out.</p>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (\App\Models\SchoolClass::query()->whereIn('id', $classIds)->ordered()->get() as $class)
                <x-button variant="secondary" :href="route('admin.classes.slips.show', $class)" class="h-10">Login slips: {{ $class->name }}</x-button>
            @endforeach
            <x-button variant="ghost" :href="route('admin.students.index')">View students</x-button>
        </div>
    </x-card>

    @if (count($imported))
        <x-table class="mt-5">
            <x-slot:head><th>Student</th><th>Admission no.</th><th>Class</th></x-slot:head>
            @foreach ($imported as $row)
                <tr><td class="cell-title">{{ $row['name'] }}</td><td data-label="Admission no."><span class="font-mono text-xs">{{ $row['admission_no'] }}</span></td><td data-label="Class">{{ $row['class'] }}</td></tr>
            @endforeach
        </x-table>
    @endif
@endsection
