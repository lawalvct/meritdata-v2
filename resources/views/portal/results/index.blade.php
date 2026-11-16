@extends('layouts.app')

@section('title', 'Results')
@section('heading', 'Results')

@section('content')
    @if ($children->count() > 1)
        <div class="mb-4 flex flex-wrap gap-2">
            <a href="{{ route('portal.results.index') }}" @class(['inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => ! $focus, 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $focus])>All children</a>
            @foreach ($children as $child)
                <a href="{{ route('portal.results.index', ['child' => $child->id]) }}" @class(['inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => $focus?->is($child), 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => ! $focus?->is($child)])>{{ $child->first_name }}</a>
            @endforeach
        </div>
    @endif

    @if ($sections->isEmpty())
        <x-card><x-empty icon="document-chart-bar" title="Nothing to show yet">{{ $isParent ? 'No children are linked to your account yet.' : 'No student record is linked to your account.' }}</x-empty></x-card>
    @endif

    <div class="flex flex-col gap-5">
        @foreach ($sections as $section)
            <x-card :title="$isParent ? $section['student']->full_name : null">
                @include('portal._results', ['results' => $section['results']])
            </x-card>
        @endforeach
    </div>
@endsection
