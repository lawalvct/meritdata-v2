@extends('layouts.app')

@section('title', 'My Subjects')
@section('heading', 'My Subjects')

@section('content')
    @if (! $term)
        <x-card><x-empty icon="calendar-days" title="No active term yet">Scores are entered for the active term. Ask an admin to set it.</x-empty></x-card>
    @else
        <x-page-header :description="'Tap a subject to enter scores for '.$term->label.'.'">
            @if ($canSeeAll)
                <x-button variant="secondary" :href="route('staff.subjects.index', $all ? [] : ['all' => 1])" class="h-10">{{ $all ? 'Only mine' : 'Show all subjects' }}</x-button>
            @endif
        </x-page-header>

        @if ($cards->isEmpty())
            <x-card><x-empty icon="book-open" title="No subjects assigned yet">Your subjects appear here once an admin assigns them to you on a class page.</x-empty></x-card>
        @else
            @include('staff.subjects._cards')
        @endif
    @endif
@endsection
