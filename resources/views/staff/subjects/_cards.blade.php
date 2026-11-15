{{-- Cards like "JSS 1 · Mathematics, 18/32 entered". Expects $cards from ScoreSheet::cardsFor(). --}}
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($cards as $card)
        @php($percent = $card['total'] > 0 ? round($card['entered'] / $card['total'] * 100) : 0)
        <a href="{{ route('staff.scores.edit', $card['classSubject']) }}"
           class="block rounded-xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-brand-300 focus-visible:outline-2 focus-visible:outline-brand-600">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $card['classSubject']->schoolClass->name }}</p>
                    <p class="truncate font-semibold text-slate-900">{{ $card['classSubject']->subject->name }}</p>
                </div>
                @if ($card['locked']) <x-badge color="amber">Locked</x-badge>
                @elseif ($card['total'] > 0 && $card['entered'] === $card['total']) <x-badge color="green">Done</x-badge> @endif
            </div>
            <p class="mt-3 text-sm text-slate-600"><span class="font-semibold tabular-nums text-slate-900">{{ $card['entered'] }}/{{ $card['total'] }}</span> entered</p>
            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-brand-600" style="width: {{ $percent }}%"></div>
            </div>
        </a>
    @endforeach
</div>
