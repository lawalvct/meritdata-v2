@extends('layouts.app')

@section('title', 'Classes')
@section('heading', 'Classes')

@section('content')
    <x-page-header description="Classes by section. Each arm (JSS 1A, JSS 1B) is its own class. Open a class to choose its subjects and teachers.">
        <x-button :href="route('admin.classes.create')">Add class</x-button>
    </x-page-header>

    <div class="flex flex-col gap-6">
        @foreach ($sections as $section)
            <section aria-labelledby="section-{{ $section->id }}">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="section-{{ $section->id }}" class="font-semibold text-slate-900">{{ $section->name }}</h2>
                    <a href="{{ route('admin.classes.create', ['section' => $section->id]) }}" class="inline-flex min-h-10 items-center text-sm font-medium text-brand-700 hover:text-brand-900">+ Add class</a>
                </div>

                @if ($section->classes->isEmpty())
                    <p class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">No classes in {{ $section->name }} yet.</p>
                @else
                    <x-table>
                        <x-slot:head>
                            <th>Class</th>
                            <th>Class teacher</th>
                            <th>Subjects</th>
                            <th>Score formula</th>
                            <th>Promotes to</th>
                            <th></th>
                        </x-slot:head>

                        @foreach ($section->classes as $class)
                            <tr @class(['opacity-60' => ! $class->is_active])>
                                <td class="cell-title">
                                    <a href="{{ route('admin.classes.show', $class) }}" class="hover:text-brand-700">{{ $class->name }}</a>
                                    @unless ($class->is_active)
                                        <x-badge class="ml-2">Inactive</x-badge>
                                    @endunless
                                </td>
                                <td data-label="Class teacher">{{ $class->classTeacher?->name ?? '—' }}</td>
                                <td data-label="Subjects">{{ $class->class_subjects_count }}</td>
                                <td data-label="Formula">
                                    @if ($class->scheme)
                                        <x-badge color="sky">{{ $class->scheme->name }}</x-badge>
                                    @else
                                        <span class="text-slate-500">Default</span>
                                    @endif
                                </td>
                                <td data-label="Promotes to">{{ $class->nextClass?->name ?? 'Graduates' }}</td>
                                <td class="cell-actions">
                                    <x-button variant="secondary" :href="route('admin.classes.show', $class)" class="h-9">Open</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>
        @endforeach
    </div>
@endsection
