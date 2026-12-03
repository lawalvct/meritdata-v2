@extends('layouts.app')

@php($pageTitle = $canSeeAll ? 'Score entry' : 'My Subjects')
@section('title', $pageTitle)
@section('heading', $pageTitle)

@section('content')
    @if (! $term)
        <x-card>
            <x-empty icon="calendar-days" title="No active term yet">
                @if ($canSeeAll)
                    Set the active term in Sessions &amp; terms to start entering scores.
                @else
                    Ask an admin to set the active term to start entering scores.
                @endif
            </x-empty>
        </x-card>
    @else
        <x-page-header :description="'Choose a subject to enter scores for '.$term->label.'.'">
            @if ($canSeeAll && $classes->isNotEmpty())
                <form method="GET" action="{{ route('staff.subjects.index') }}" class="flex flex-wrap items-end gap-2">
                    <x-form.select name="class" label="Class" :options="$classes->all() + ['all' => 'All classes']" :value="$classId ?? 'all'" />
                    <x-button variant="secondary">Show subjects</x-button>
                </form>
            @endif
        </x-page-header>

        @if ($cards->isEmpty())
            <x-card>
                @if ($canSeeAll)
                    <x-empty icon="book-open" title="No subjects available">Add subjects to an active class from the Classes page.</x-empty>
                @else
                    <x-empty icon="book-open" title="No subjects assigned yet">Your subjects appear here once an admin assigns them to you on a class page.</x-empty>
                @endif
            </x-card>
        @else
            @include('staff.subjects._cards')
        @endif
    @endif
@endsection
