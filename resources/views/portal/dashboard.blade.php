@extends('layouts.app')

@section('title', $isParent ? 'My children' : 'Home')
@section('heading', $isParent ? 'My children' : 'Home')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        @if ($children->isEmpty())
            <x-card>
                @if ($isParent)
                    <x-empty icon="user-group" title="No children linked yet">Your children will appear here once the school links them to your phone number.</x-empty>
                @else
                    <x-empty icon="document-chart-bar" title="No student record yet">Please contact the school office.</x-empty>
                @endif
            </x-card>
        @endif

        @foreach ($children as $child)
            @php($student = $child['student'])
            <x-card>
                <div class="flex items-center gap-4">
                    @if ($child['photo'])
                        <img src="{{ $child['photo'] }}" alt="" class="size-16 rounded-full object-cover">
                    @else
                        <span class="grid size-16 shrink-0 place-items-center rounded-full bg-brand-100 text-xl font-semibold text-brand-800">{{ str($student->first_name)->substr(0, 1) }}{{ str($student->last_name)->substr(0, 1) }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-lg font-semibold text-slate-900">{{ $student->full_name }}</p>
                        <p class="text-sm text-slate-500">{{ $child['class'] ?? 'Not enrolled this session' }}@if ($term) · {{ $term->label }} @endif</p>
                        <p class="font-mono text-xs text-slate-400">{{ $student->admission_no }}</p>
                    </div>
                </div>

                <div class="mt-4 border-t border-slate-100 pt-3">
                    <h3 class="text-sm font-semibold text-slate-700">{{ $child['latest'] ? 'Latest result' : 'Results' }}</h3>
                    @if ($child['latest'])
                        @include('portal._results', ['results' => collect([$child['latest']])])
                        @if ($child['results']->count() > 1)
                            <a href="{{ route('portal.results.index', $isParent ? ['child' => $student->id] : []) }}" class="inline-flex min-h-10 items-center text-sm font-medium text-brand-700 hover:text-brand-900">All results →</a>
                        @endif
                    @else
                        @include('portal._results', ['results' => $child['results']])
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>
@endsection
