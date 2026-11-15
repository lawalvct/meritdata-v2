@extends('layouts.app')

@section('title', $subject->exists ? $subject->name : 'Add subject')
@section('heading', $subject->exists ? $subject->name : 'Add subject')

@section('content')
    <x-page-header :back="route('admin.subjects.index')" back-label="Subjects" />

    <form method="POST" action="{{ $subject->exists ? route('admin.subjects.update', $subject) : route('admin.subjects.store') }}" class="max-w-xl">
        @csrf
        @if ($subject->exists)
            @method('PUT')
        @endif

        <x-card>
            <div class="flex flex-col gap-4">
                <x-form.input name="name" label="Subject name" :value="$subject->name" required autofocus />
                <x-form.input name="code" label="Short code" :value="$subject->code" maxlength="10" autocapitalize="characters"
                              hint="Letters and numbers, e.g. MTH. Used in spreadsheets and the broadsheet." required />
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <x-form.checkbox name="is_active" label="Active (can be offered by classes)" :checked="$subject->is_active" />
                </div>
            </div>
        </x-card>

        <div class="mt-5 flex flex-wrap items-center gap-2">
            <x-button>{{ $subject->exists ? 'Save subject' : 'Add subject' }}</x-button>
            <x-button variant="ghost" :href="route('admin.subjects.index')">Cancel</x-button>
        </div>
    </form>

    @if ($subject->exists)
        <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" class="mt-8 max-w-xl"
              x-data x-on:submit="if (! confirm(@js("Delete {$subject->name}? This cannot be undone."))) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <x-button variant="ghost" class="text-red-700 hover:bg-red-50 hover:text-red-800">Delete subject</x-button>
        </form>
    @endif
@endsection
