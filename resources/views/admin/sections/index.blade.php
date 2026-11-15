@extends('layouts.app')

@section('title', 'Sections')
@section('heading', 'Settings')

@section('content')
    <x-settings-nav />

    <x-page-header description="Each class belongs to a section. The section decides the school name and head printed on its report cards." />

    <x-table>
        <x-slot:head>
            <th>Section</th>
            <th>Name on reports</th>
            <th>Head</th>
            <th>Classes</th>
            <th></th>
        </x-slot:head>

        @foreach ($sections as $section)
            <tr>
                <td class="cell-title">{{ $section->name }}</td>
                <td data-label="On reports">{{ $section->report_school_name }}</td>
                <td data-label="Head">{{ $section->head_title }}{{ $section->head_name ? ': '.$section->head_name : '' }}</td>
                <td data-label="Classes">{{ $section->classes_count }}</td>
                <td class="cell-actions">
                    <x-button variant="secondary" :href="route('admin.settings.sections.edit', $section)" class="h-9">Edit</x-button>
                </td>
            </tr>
        @endforeach
    </x-table>
@endsection
