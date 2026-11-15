@extends('layouts.app')

@section('title', $academicSession->exists ? $academicSession->name : 'New session')
@section('heading', $academicSession->exists ? $academicSession->name : 'New session')

@section('content')
    <x-page-header :back="route('admin.sessions.index')" back-label="Sessions & terms"
                   :description="$academicSession->exists ? null : 'The 1st, 2nd and 3rd terms are created with the session. Dates can be filled in now or later.'" />

    <form method="POST" action="{{ $academicSession->exists ? route('admin.sessions.update', $academicSession) : route('admin.sessions.store') }}" class="max-w-4xl">
        @csrf
        @if ($academicSession->exists)
            @method('PUT')
        @endif

        <div class="flex flex-col gap-5">
            <x-card title="Session">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.input name="name" label="Name" :value="$academicSession->name" placeholder="2026/2027" inputmode="numeric" required />
                    <x-form.input name="starts_on" label="Starts" type="date" :value="$academicSession->starts_on?->format('Y-m-d')" />
                    <x-form.input name="ends_on" label="Ends" type="date" :value="$academicSession->ends_on?->format('Y-m-d')" />
                </div>
            </x-card>

            <div class="grid gap-5 md:grid-cols-3">
                @foreach ([1 => '1st Term', 2 => '2nd Term', 3 => '3rd Term'] as $number => $label)
                    @php($term = $terms[$number] ?? null)
                    <x-card :title="$label">
                        <div class="flex flex-col gap-4">
                            <x-form.input :name="'terms['.$number.'][starts_on]'" label="Starts" type="date" :value="$term?->starts_on?->format('Y-m-d')" />
                            <x-form.input :name="'terms['.$number.'][ends_on]'" label="Ends" type="date" :value="$term?->ends_on?->format('Y-m-d')" />
                            <x-form.input :name="'terms['.$number.'][next_term_begins_on]'" label="Next term begins" type="date"
                                          :value="$term?->next_term_begins_on?->format('Y-m-d')" hint="Printed on report cards." />
                            <x-form.input :name="'terms['.$number.'][days_opened]'" label="Days school opened" type="number" min="0" max="366" inputmode="numeric"
                                          :value="$term?->days_opened" />
                        </div>
                    </x-card>
                @endforeach
            </div>

            @unless ($academicSession->exists)
                <div class="rounded-lg bg-sky-50 px-3 py-2">
                    <x-form.checkbox name="activate" label="Make its 1st Term the active term now" />
                </div>
            @endunless
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <x-button>{{ $academicSession->exists ? 'Save session' : 'Create session' }}</x-button>
            <x-button variant="ghost" :href="route('admin.sessions.index')">Cancel</x-button>
        </div>
    </form>
@endsection
