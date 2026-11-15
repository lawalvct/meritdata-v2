@extends('layouts.app')

@section('title', 'Home')
@section('heading', 'Home')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        <x-card title="My subjects">
            <x-empty icon="book-open" title="No subjects assigned yet">
                Your classes and subjects will appear here once the admin assigns them. Tap one to enter scores.
            </x-empty>
        </x-card>
    </div>
@endsection
