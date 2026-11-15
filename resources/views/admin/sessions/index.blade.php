@extends('layouts.app')

@section('title', 'Sessions & terms')
@section('heading', 'Sessions & terms')

@section('content')
    <x-page-header description="The active term decides what every score sheet, dashboard and report card shows. Switch it when a new term starts.">
        <x-button :href="route('admin.sessions.create')">New session</x-button>
    </x-page-header>

    @if ($sessions->isEmpty())
        <x-card>
            <x-empty icon="calendar-days" title="No sessions yet">
                Create the current session. Its three terms are added for you.
                <x-slot:action><x-button :href="route('admin.sessions.create')">New session</x-button></x-slot:action>
            </x-empty>
        </x-card>
    @endif

    <div class="flex flex-col gap-5">
        @foreach ($sessions as $session)
            <x-card :title="$session->name"
                    :description="$session->starts_on ? $session->starts_on->format('j M Y').' – '.($session->ends_on?->format('j M Y') ?? '…') : null">
                <x-slot:actions>
                    <x-button variant="secondary" :href="route('admin.sessions.edit', $session)" class="h-9">Edit dates</x-button>
                </x-slot:actions>

                <ul class="grid gap-3 lg:grid-cols-3">
                    @foreach ($session->terms as $term)
                        @php($active = $activeTerm?->is($term))
                        <li @class([
                            'flex flex-col rounded-lg border p-3 text-sm',
                            'border-brand-600 bg-brand-50/60 ring-1 ring-brand-600' => $active,
                            'border-slate-200' => ! $active,
                        ])>
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-slate-900">{{ $term->name }}</p>
                                @if ($active)
                                    <x-badge color="brand">Active</x-badge>
                                @elseif ($term->hasEnded())
                                    <x-badge>Ended</x-badge>
                                @endif
                            </div>
                            <dl class="mt-2 flex-1 space-y-1 text-slate-600">
                                <div class="flex justify-between gap-2"><dt>Dates</dt><dd class="text-right">{{ $term->starts_on?->format('j M') ?? '—' }} – {{ $term->ends_on?->format('j M Y') ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-2"><dt>Days opened</dt><dd>{{ $term->days_opened ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-2"><dt>Next term begins</dt><dd>{{ $term->next_term_begins_on?->format('j M Y') ?? '—' }}</dd></div>
                            </dl>
                            @unless ($active)
                                <form method="POST" action="{{ route('admin.active-term.update') }}" class="mt-3"
                                      x-data x-on:submit="if (! confirm(@js("Make {$term->label} the active term? Score sheets, dashboards and report cards will switch to it."))) $event.preventDefault()">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="term_id" value="{{ $term->id }}">
                                    <x-button variant="secondary" class="h-10 w-full">Make active</x-button>
                                </form>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endforeach
    </div>
@endsection
