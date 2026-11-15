@extends('layouts.app')

@section('title', 'Check import')
@section('heading', 'Check import')

@section('content')
    <x-page-header :back="route('admin.students.import.create')" back-label="Upload a different file" />

    <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
        @php($invalid = count($rows) - $valid)
        <x-badge color="green">{{ $valid }} ready</x-badge>
        @if ($invalid > 0)
            <x-badge color="red">{{ $invalid }} with problems (will be skipped)</x-badge>
        @endif
    </div>

    <x-table>
        <x-slot:head><th>Row</th><th>Student</th><th>Class</th><th>Parent</th><th>Check</th></x-slot:head>
        @foreach ($rows as $row)
            <tr @class(['bg-red-50/60' => $row['errors']])>
                <td class="cell-title">{{ $row['line'] }}</td>
                <td data-label="Student">{{ $row['data']['last_name'] }} {{ $row['data']['first_name'] }} {{ $row['data']['middle_name'] }}</td>
                <td data-label="Class">{{ $row['data']['class_name'] ?: '—' }}</td>
                <td data-label="Parent">{{ $row['data']['guardian_name'] ?? '—' }} {{ $row['data']['guardian_phone'] }}</td>
                <td data-label="Check" class="md:text-left">
                    @if ($row['errors'])
                        <ul class="text-left text-red-700">@foreach ($row['errors'] as $error) <li>{{ $error }}</li> @endforeach</ul>
                    @else
                        <x-badge color="green">OK</x-badge>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-table>

    <form method="POST" action="{{ route('admin.students.import.store') }}" class="mt-5 flex flex-wrap gap-2">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-button :disabled="$valid === 0">Import {{ $valid }} {{ Str::plural('student', $valid) }}</x-button>
        <x-button variant="ghost" :href="route('admin.students.import.create')">Cancel</x-button>
    </form>
@endsection
