@extends('layouts.app')

@section('title', $student->full_name)
@section('heading', $student->full_name)

@section('content')
    <x-page-header :back="route('admin.students.index')" back-label="Students">
        <x-button variant="secondary" :href="route('admin.students.edit', $student)">Edit</x-button>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-card class="lg:col-span-1">
            <div class="flex items-center gap-4">
                @if ($photo)
                    <img src="{{ $photo }}" alt="" class="size-16 rounded-full object-cover">
                @else
                    <span class="grid size-16 shrink-0 place-items-center rounded-full bg-brand-100 text-xl font-semibold text-brand-800">{{ $student->user->initials }}</span>
                @endif
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900">{{ $student->full_name }}</p>
                    <p class="font-mono text-xs text-slate-500">{{ $student->admission_no }}</p>
                    <x-badge :color="match ($student->status) { 'active' => 'green', 'graduated' => 'sky', default => 'gray' }" class="mt-1">{{ ucfirst($student->status) }}</x-badge>
                </div>
            </div>
            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach ([
                    'Class' => $current?->schoolClass->name,
                    'Gender' => ucfirst($student->gender),
                    'Date of birth' => $student->date_of_birth?->format('j M Y'),
                    'Admitted' => $student->admitted_on?->format('j M Y'),
                    'Religion' => $student->religion,
                    'Blood / genotype' => collect([$student->blood_group, $student->genotype])->filter()->implode(' / '),
                    'State / LGA' => collect([$student->state_of_origin, $student->lga])->filter()->implode(' / '),
                    'Address' => $student->address,
                ] as $label => $value)
                    <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-medium text-slate-900">{{ $value ?: '—' }}</dd></div>
                @endforeach
            </dl>
            <form method="POST" action="{{ route('admin.students.password', $student) }}" class="mt-4" x-data x-on:submit="if (! confirm('Give this student a new temporary password?')) $event.preventDefault()">
                @csrf @method('PUT')
                <x-button variant="secondary" class="h-10">Reset password</x-button>
            </form>
        </x-card>

        <div class="flex flex-col gap-5 lg:col-span-2">
            <x-card title="Parents">
                @forelse ($student->guardians as $guardian)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm {{ $loop->first ? '' : 'border-t border-slate-100' }}">
                        <div>
                            <p class="font-medium text-slate-900">{{ $guardian->name }} <span class="font-normal text-slate-500">· {{ ucfirst($guardian->pivot->relationship) }}</span></p>
                            <p class="text-slate-500">{{ $guardian->phone }}@if ($guardian->email) · {{ $guardian->email }}@endif</p>
                        </div>
                        @if ($guardian->pivot->is_primary) <x-badge color="brand">Primary</x-badge> @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No parent linked. Edit the student to add one.</p>
                @endforelse
            </x-card>

            <x-card title="Electives this session">
                @if ($electives->isEmpty())
                    <p class="text-sm text-slate-500">None registered. Electives are set per class on the class's Electives page.</p>
                @else
                    <ul class="flex flex-wrap gap-2">@foreach ($electives as $subject) <li><x-badge color="sky">{{ $subject->name }}</x-badge></li> @endforeach</ul>
                @endif
            </x-card>

            <x-card title="Class history" description="One row per session; promotion never overwrites it.">
                <x-table class="border-0 shadow-none">
                    <x-slot:head><th>Session</th><th>Class</th><th>Outcome</th></x-slot:head>
                    @forelse ($history as $enrollment)
                        <tr>
                            <td class="cell-title">{{ $enrollment->academicSession->name }}</td>
                            <td data-label="Class">{{ $enrollment->schoolClass->name }}</td>
                            <td data-label="Outcome">{{ $enrollment->outcome ? ucfirst($enrollment->outcome) : 'In progress' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-slate-500">Not enrolled in any session yet.</td></tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
@endsection
