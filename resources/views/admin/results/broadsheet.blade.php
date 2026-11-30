@extends('layouts.app')

@section('title', $class->name.' broadsheet')
@section('heading', $class->name.' broadsheet')

@section('content')
    <x-page-header :back="route('admin.results.index', $term)" back-label="Results" :description="$term->label.'. Subject totals out of 100; a dash means not entered.'">
        <x-button variant="secondary" :href="route('admin.results.broadsheet.pdf', [$term, $class])" class="h-10">Download PDF</x-button>
        <x-button variant="secondary" :href="route('admin.results.broadsheet.export', [$term, $class])" class="h-10">Download Excel</x-button>
    </x-page-header>

    @if ($rows->isEmpty())
        <x-card><x-empty icon="chart-bar" title="Nothing compiled yet">Results appear once scores are saved.</x-empty></x-card>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Pos</th>
                        <th class="sticky left-0 bg-slate-50 px-3 py-2.5 text-left">Student</th>
                        @foreach ($subjects as $cs)
                            <th scope="col" class="min-w-10 border-x border-slate-200 px-2 py-2.5 text-center align-bottom normal-case tracking-normal">
                                <span class="inline-block max-h-48 rotate-180 wrap-anywhere [writing-mode:vertical-rl]">{{ $cs->subject->name }}</span>
                            </th>
                        @endforeach
                        <th class="px-3 py-2.5 text-right">Total</th><th class="px-3 py-2.5 text-right">Avg</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-2 tabular-nums">{{ $row['result']->position ?? '—' }}</td>
                            <td class="sticky left-0 whitespace-nowrap bg-white px-3 py-2 font-medium text-slate-900">
                                <a href="{{ route('report-cards.show', $row['result']) }}" class="hover:text-brand-700">{{ $row['result']->student->full_name }}</a>
                                @if ($row['result']->is_provisional) <x-badge color="amber" class="ml-1">Provisional</x-badge> @endif
                            </td>
                            @foreach ($subjects as $cs)
                                <td class="px-2 py-2 text-center tabular-nums text-slate-700">{{ $row['scores'][$cs->subject_id] ?? '—' }}</td>
                            @endforeach
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ rtrim(rtrim(number_format($row['result']->total, 1, '.', ''), '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ number_format($row['result']->average, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
