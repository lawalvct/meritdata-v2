@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        <section aria-labelledby="accounts-heading">
            <h3 id="accounts-heading" class="mb-3 text-sm font-semibold text-slate-700">Active accounts</h3>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach ($accountCounts as $label => $count)
                    <x-stat :label="$label" :value="number_format($count)" />
                @endforeach
            </div>
        </section>

        <x-card title="Results progress">
            <x-empty icon="chart-bar" title="Nothing to show yet">
                Once sessions, classes and subjects are set up, this grid shows how many scores each class has entered, with visibility and lock switches.
            </x-empty>
        </x-card>
    </div>
@endsection
