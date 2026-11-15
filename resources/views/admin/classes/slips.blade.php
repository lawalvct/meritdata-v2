@extends('layouts.app')

@section('title', 'Login slips')
@section('heading', 'Login slips')

@section('content')
    <x-page-header :back="route('admin.classes.show', $schoolClass)" :back-label="$schoolClass->name" />

    <x-card :title="$schoolClass->name.' login slips'" class="max-w-xl">
        @if ($total === 0)
            <x-empty icon="users" title="No students enrolled">Enrol students in {{ $schoolClass->name }} first.</x-empty>
        @else
            <p class="text-sm text-slate-600">{{ $total }} {{ Str::plural('student', $total) }} in this class. A PDF is generated with each student's admission number and a temporary password (and their parent's phone login).</p>
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Printing sets <strong>new</strong> temporary passwords for the {{ $pending }} {{ Str::plural('student', $pending) }} who {{ $pending === 1 ? "hasn't" : "haven't" }} signed in yet, so older slips for them stop working. Those who already chose their own password are listed as "already chosen".
            </p>
            <form method="POST" action="{{ route('admin.classes.slips.store', $schoolClass) }}" class="mt-4">
                @csrf
                <x-button>Generate PDF</x-button>
            </form>
        @endif
    </x-card>
@endsection
