@extends('layouts.app')

@section('title', 'Head remarks')
@section('heading', 'Head remarks')

@section('content')
    <x-page-header :back="route('admin.results.index', $term)" back-label="Results" :description="$class->name.' · '.$term->label.'. Pre-filled from the comment bank by average; edit any remark, then save.'" />

    <form method="POST" action="{{ route('admin.results.head-remarks.update', [$term, $class]) }}" class="pb-20 md:pb-4">
        @csrf @method('PUT')
        <ul class="flex flex-col gap-3">
            @foreach ($rows as $row)
                <li class="rounded-xl border border-slate-200 bg-white p-3">
                    <div class="mb-1.5 flex items-baseline justify-between gap-2">
                        <p class="font-medium text-slate-900">{{ $row['result']->student->full_name }}</p>
                        <p class="text-sm tabular-nums text-slate-500">Avg {{ number_format($row['result']->average, 1) }}%</p>
                    </div>
                    <input type="text" maxlength="255" name="rows[{{ $row['result']->student_id }}]" value="{{ $row['remark'] }}" aria-label="Head remark for {{ $row['result']->student->full_name }}"
                           class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base sm:text-sm">
                </li>
            @endforeach
        </ul>
        <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 border-t border-slate-200 bg-white/95 p-3 backdrop-blur md:sticky md:bottom-0 md:mt-4 md:rounded-xl md:border">
            <x-button class="w-full md:w-auto">Save head remarks</x-button>
        </div>
    </form>
@endsection
