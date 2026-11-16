{{-- Term result rows for one student. Expects $results: [{result, visible}] from PortalResults::resultsFor(). --}}
@if ($results->isEmpty())
    <p class="py-3 text-sm text-slate-500">No results yet. They appear here as soon as they are ready.</p>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($results as $item)
            @php($result = $item['result'])
            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900">{{ $result->term->name }} · {{ $result->term->academicSession->name }}</p>
                    @if ($item['visible'])
                        <p class="text-sm text-slate-500">
                            {{ $result->schoolClass?->name }} · Average {{ number_format($result->average, 1) }}%
                            @if (config('school.show_position') && $result->position) · Position {{ $result->position }} of {{ $result->class_size }} @endif
                        </p>
                        @if ($result->is_provisional) <x-badge color="amber" class="mt-1">Provisional</x-badge> @endif
                    @else
                        <p class="text-sm text-slate-500">Results for this term are not available yet.</p>
                    @endif
                </div>
                @if ($item['visible'])
                    <div class="flex gap-2">
                        <x-button variant="secondary" :href="route('report-cards.show', $result)" class="h-10">View</x-button>
                        <x-button variant="secondary" :href="route('report-cards.pdf', $result)" class="h-10">PDF</x-button>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
