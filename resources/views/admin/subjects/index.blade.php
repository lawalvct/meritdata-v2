@extends('layouts.app')

@section('title', 'Subjects')
@section('heading', 'Subjects')

@section('content')
    <x-page-header description="Every subject the school teaches. Choose which classes offer each one on the class page.">
        <x-button :href="route('admin.subjects.create')">Add subject</x-button>
    </x-page-header>

    @if ($subjects->isEmpty())
        <x-card>
            <x-empty icon="book-open" title="No subjects yet">Add the subjects your school teaches.</x-empty>
        </x-card>
    @else
        <x-table>
            <x-slot:head>
                <th>Subject</th>
                <th>Code</th>
                <th>Offered by</th>
                <th>Status</th>
                <th></th>
            </x-slot:head>

            @foreach ($subjects as $subject)
                <tr>
                    <td class="cell-title">{{ $subject->name }}</td>
                    <td data-label="Code"><span class="font-mono text-xs">{{ $subject->code }}</span></td>
                    <td data-label="Offered by">{{ trans_choice(':count class|:count classes', $subject->class_subjects_count) }}</td>
                    <td data-label="Status">
                        @if ($subject->is_active)
                            <x-badge color="green">Active</x-badge>
                        @else
                            <x-badge>Inactive</x-badge>
                        @endif
                    </td>
                    <td class="cell-actions">
                        <x-button variant="secondary" :href="route('admin.subjects.edit', $subject)" class="h-9">Edit</x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
