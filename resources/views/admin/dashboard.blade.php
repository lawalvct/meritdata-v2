@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="flex flex-col gap-5">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h2 class="text-xl font-bold text-slate-900">Welcome, {{ auth()->user()->name }}</h2>
        </div>

        @if ($activeTerm && $nextTerm)
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="status">
                <div class="flex items-start gap-3">
                    <x-icon name="calendar-days" class="mt-0.5 size-6 text-amber-700" />
                    <p class="text-sm text-amber-900">
                        <span class="font-semibold">{{ $activeTerm->name }} ended on {{ $activeTerm->ends_on->format('j M') }}.</span>
                        Switch to {{ $nextTerm->label }}?
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.active-term.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="term_id" value="{{ $nextTerm->id }}">
                    <x-button class="w-full sm:w-auto">Switch to {{ $nextTerm->name }}</x-button>
                </form>
            </div>
        @elseif (! $activeTerm)
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="status">
                <p class="text-sm text-amber-900"><span class="font-semibold">No active term yet.</span> Score sheets and report cards need one.</p>
                <x-button :href="route('admin.sessions.index')" class="w-full sm:w-auto">Set the active term</x-button>
            </div>
        @endif

        <section aria-labelledby="setup-heading">
            <h3 id="setup-heading" class="mb-3 text-sm font-semibold text-slate-700">School setup</h3>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <a href="{{ route('admin.sessions.index') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-brand-600">
                    <x-stat label="Active term" :value="$activeTerm?->name ?? '—'" :hint="$activeTerm?->academicSession->name ?? 'Not set'" icon="calendar-days" class="h-full hover:border-brand-300" />
                </a>
                <a href="{{ route('admin.classes.index') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-brand-600">
                    <x-stat label="Classes" :value="$setup['classes']" hint="Active this session" icon="building-library" class="h-full hover:border-brand-300" />
                </a>
                <a href="{{ route('admin.subjects.index') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-brand-600">
                    <x-stat label="Subjects" :value="$setup['subjects']" hint="Active" icon="book-open" class="h-full hover:border-brand-300" />
                </a>
                <a href="{{ route('admin.schemes.index') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-brand-600">
                    <x-stat label="Default formula" :value="collect($setup['defaultScheme']?->formula()->components() ?? [])->map(fn ($c) => (float) $c['weight'])->implode(' · ') ?: '—'"
                            :hint="$setup['defaultScheme']?->name ?? 'Not set'" icon="calculator" class="h-full hover:border-brand-300" />
                </a>
            </div>
        </section>

        <section aria-labelledby="accounts-heading">
            <h3 id="accounts-heading" class="mb-3 text-sm font-semibold text-slate-700">Active accounts</h3>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach ($accountCounts as $label => $count)
                    <x-stat :label="$label" :value="number_format($count)" />
                @endforeach
            </div>
        </section>

        <x-card title="Recent enquiries">
            <x-slot:actions><x-button variant="secondary" :href="route('admin.enquiries.index')" class="h-9">Open inbox{{ $newEnquiries ? ' ('.$newEnquiries.')' : '' }}</x-button></x-slot:actions>
            @forelse ($recentEnquiries as $enquiry)
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm first:border-0">
                    <div class="min-w-0"><p class="truncate font-medium text-slate-900">{{ $enquiry->name }} <span class="font-normal text-slate-500">· {{ $enquiry->type === 'admission' ? 'Admission' : 'Message' }}</span></p><p class="truncate text-slate-500">{{ $enquiry->message ?: $enquiry->child_name }}</p></div>
                    <span class="shrink-0 text-xs text-slate-400">{{ $enquiry->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">No new enquiries.</p>
            @endforelse
        </x-card>

        <x-card title="Results progress">
            <x-empty icon="chart-bar" title="Nothing to show yet">
                Once students and scores are in, this grid shows how many scores each class has entered, with visibility and lock switches.
            </x-empty>
        </x-card>
    </div>
@endsection
