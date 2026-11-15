@extends('layouts.app')

@section('title', $section->name)
@section('heading', $section->name)

@section('content')
    <x-page-header :back="route('admin.settings.sections.index')" back-label="Sections" />

    <form method="POST" action="{{ route('admin.settings.sections.update', $section) }}" class="max-w-xl">
        @csrf
        @method('PUT')

        <x-card>
            <div class="flex flex-col gap-4">
                <x-form.input name="name" label="Section name" :value="$section->name" required />
                <x-form.input name="report_school_name" label="School name on report cards" :value="$section->report_school_name" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="head_title" label="Head's title" :value="$section->head_title" hint="e.g. Principal, Head Teacher" required />
                    <x-form.input name="head_name" label="Head's name" :value="$section->head_name" />
                </div>
            </div>
        </x-card>

        <div class="mt-5 flex gap-2">
            <x-button>Save section</x-button>
            <x-button variant="ghost" :href="route('admin.settings.sections.index')">Cancel</x-button>
        </div>
    </form>

    <x-card title="Head's signature" description="Printed beside the head's remark on this section's report cards." class="mt-5 max-w-xl">
        <x-signature-field :action="route('admin.settings.sections.signature.update', $section)" :delete-action="route('admin.settings.sections.signature.destroy', $section)" :current="$signature" label="Current signature" />
    </x-card>
@endsection
