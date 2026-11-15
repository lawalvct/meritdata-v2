@extends('layouts.app')

@section('title', 'Import students')
@section('heading', 'Import students')

@section('content')
    <x-page-header :back="route('admin.students.index')" back-label="Students" />

    @unless ($hasTerm)
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Set the active term first (Sessions &amp; terms): imported students are enrolled in the active session.
        </div>
    @endunless

    <div class="grid max-w-4xl gap-5 lg:grid-cols-2">
        <x-card title="1. Get the template">
            <p class="text-sm text-slate-600">Download the CSV template, fill in one row per student, and keep the header row. In Excel use <em>Save As → CSV</em>.</p>
            <ul class="mt-3 list-inside list-disc text-sm text-slate-600">
                <li><strong>Required:</strong> first_name, last_name, gender, class</li>
                <li><strong>class</strong> must match an active class name, e.g. JSS 1</li>
                <li><strong>gender</strong>: male / female (or M / F)</li>
                <li><strong>date_of_birth</strong>: YYYY-MM-DD or DD/MM/YYYY</li>
                <li><strong>guardian_phone</strong> links or creates the parent login</li>
            </ul>
            <div class="mt-4"><x-button variant="secondary" :href="route('admin.students.import.template')">Download template</x-button></div>
        </x-card>

        <x-card title="2. Upload and check">
            <form method="POST" action="{{ route('admin.students.import.preview') }}" enctype="multipart/form-data" class="flex flex-col gap-3">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" required
                       class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                @error('file') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="text-xs text-slate-500">You'll see every row and any problems before anything is saved.</p>
                <div><x-button :disabled="! $hasTerm">Check file</x-button></div>
            </form>
        </x-card>
    </div>
@endsection
