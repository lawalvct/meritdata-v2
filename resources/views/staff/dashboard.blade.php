@extends('layouts.app')

@section('title', 'Home')
@section('heading', 'Home')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        <section aria-labelledby="subjects-heading">
            <h3 id="subjects-heading" class="mb-3 text-sm font-semibold text-slate-700">My subjects</h3>
            @if ($cards->isEmpty())
                <x-card><x-empty icon="book-open" title="No subjects assigned yet">Your classes and subjects will appear here once the admin assigns them. Tap one to enter scores.</x-empty></x-card>
            @else
                @include('staff.subjects._cards')
            @endif
        </section>

        @if ($myClasses->isNotEmpty())
            <section aria-labelledby="class-heading">
                <h3 id="class-heading" class="mb-3 text-sm font-semibold text-slate-700">My class</h3>
                @foreach ($myClasses as $class)
                    <a href="{{ route('staff.my-class.edit', ['class' => $class->id]) }}" class="mb-2 flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs hover:border-brand-300">
                        <span class="font-semibold text-slate-900">{{ $class->name }}</span>
                        <span class="text-sm text-brand-700">Attendance &amp; remarks →</span>
                    </a>
                @endforeach
            </section>
        @endif
    </div>
@endsection
