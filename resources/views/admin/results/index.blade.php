@extends('layouts.app')

@section('title', 'Results')
@section('heading', 'Results')

@section('content')
    <x-page-header description="Entry progress for every class. Results are visible to students and parents as soon as scores are in, until you hide them here.">
        <form method="GET" x-data x-on:change="window.location = $event.target.value" class="contents">
            <select aria-label="Term" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                @foreach ($terms as $option)
                    <option value="{{ route('admin.results.index', $option) }}" @selected($option->is($term))>{{ $option->label }}{{ $option->isActive() ? ' (active)' : '' }}</option>
                @endforeach
            </select>
        </form>
    </x-page-header>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
        <div>
            <p class="font-semibold text-slate-900">{{ $term->label }}</p>
            <p class="text-sm text-slate-500">
                @if ($term->results_visible) Results are <strong class="text-green-700">visible</strong> to students and parents (unless a class is hidden below).
                @else Results for this whole term are <strong class="text-red-700">hidden</strong> from students and parents. @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.results.term-visibility', $term) }}">
            @csrf @method('PUT')
            <x-button :variant="$term->results_visible ? 'secondary' : 'primary'" class="h-10">{{ $term->results_visible ? 'Hide whole term' : 'Show whole term' }}</x-button>
        </form>
    </div>

    @if ($rows->isEmpty())
        <x-card><x-empty icon="chart-bar" title="No classes for this term">Classes appear here when the term has been active.</x-empty></x-card>
    @else
        <ul class="grid gap-3 xl:grid-cols-2">
            @foreach ($rows as $row)
                @php($ct = $row['classTerm'])
                @php($percent = $row['expected'] > 0 ? min(100, round($row['entered'] / $row['expected'] * 100)) : 0)
                <li class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $ct->schoolClass->name }}</p>
                            <p class="text-xs text-slate-500">{{ $row['students'] }} {{ Str::plural('student', $row['students']) }}@if ($row['provisional']) · {{ $row['provisional'] }} provisional @endif</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('admin.results.class-visibility', [$term, $ct->schoolClass]) }}">
                                @csrf @method('PUT')
                                <button class="min-h-9 rounded-md" title="Switch visibility to students and parents">
                                    @if ($ct->results_visible) <x-badge color="green">Visible</x-badge> @else <x-badge color="red">Hidden</x-badge> @endif
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.results.lock', [$term, $ct->schoolClass]) }}">
                                @csrf @method('PUT')
                                <button class="min-h-9 rounded-md" title="Lock or unlock score entry">
                                    @if ($ct->scores_locked) <x-badge color="amber">Locked</x-badge> @else <x-badge>Open</x-badge> @endif
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="flex justify-between text-xs tabular-nums text-slate-600"><span>{{ $row['entered'] }}/{{ $row['expected'] }} scores entered</span><span>{{ $percent }}%</span></div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full bg-brand-600" style="width: {{ $percent }}%"></div></div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5 border-t border-slate-100 pt-3">
                        @if ($term->isActive() && $ct->schoolClass->is_active)
                            <x-button variant="secondary" :href="route('staff.subjects.index', ['class' => $ct->school_class_id])" class="h-9">Enter scores</x-button>
                        @endif
                        <x-button variant="secondary" :href="route('admin.results.broadsheet', [$term, $ct->schoolClass])" class="h-9">Broadsheet</x-button>
                        @if ($row['reports'] > 0)
                            <x-button variant="secondary" :href="route('report-cards.class', [$term, $ct->schoolClass])" class="h-9">Print reports</x-button>
                            <x-button variant="secondary" :href="route('admin.results.head-remarks.edit', [$term, $ct->schoolClass])" class="h-9">Head remarks</x-button>
                        @endif
                        <form method="POST" action="{{ route('admin.results.recalculate', [$term, $ct->schoolClass]) }}">
                            @csrf
                            <x-button variant="ghost" class="h-9">Recalculate</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
