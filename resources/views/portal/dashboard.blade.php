@extends('layouts.app')

@section('title', $isParent ? 'My children' : 'Home')
@section('heading', $isParent ? 'My children' : 'Home')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        <x-card>
            @if ($isParent)
                <x-empty icon="user-group" title="No children linked yet">
                    Your children will appear here once the school links them to your phone number.
                </x-empty>
            @else
                <x-empty icon="document-chart-bar" title="No results yet">
                    Your term results will appear here as soon as they are ready.
                </x-empty>
            @endif
        </x-card>
    </div>
@endsection
