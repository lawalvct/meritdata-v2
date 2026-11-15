@extends('layouts.app')

@section('title', $schoolClass->exists ? 'Edit '.$schoolClass->name : 'Add class')
@section('heading', $schoolClass->exists ? 'Edit '.$schoolClass->name : 'Add class')

@section('content')
    <x-page-header
        :back="$schoolClass->exists ? route('admin.classes.show', $schoolClass) : route('admin.classes.index')"
        :back-label="$schoolClass->exists ? $schoolClass->name : 'Classes'" />

    <form method="POST" action="{{ $schoolClass->exists ? route('admin.classes.update', $schoolClass) : route('admin.classes.store') }}" class="max-w-2xl">
        @csrf
        @if ($schoolClass->exists)
            @method('PUT')
        @endif

        <div class="flex flex-col gap-5">
            <x-card title="Class">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="name" label="Class name" :value="$schoolClass->name" placeholder="e.g. JSS 1A" required autofocus />
                    <x-form.select name="section_id" label="Section" :options="$sections" :value="$schoolClass->section_id" placeholder="Choose a section…" required />
                    <x-form.input name="level" label="Order" type="number" min="0" max="255" inputmode="numeric" :value="$schoolClass->level"
                                  hint="Lower numbers come first in lists." required />
                    <x-form.select name="next_class_id" label="Promotes to" :options="$classes->except($schoolClass->id)" :value="$schoolClass->next_class_id"
                                   placeholder="Nothing (graduating class)" hint="Suggested at end-of-session promotion." />
                    <div class="sm:col-span-2">
                        <x-form.select name="class_teacher_id" label="Class teacher" :options="$teachers" :value="$schoolClass->class_teacher_id"
                                       placeholder="Not assigned yet" hint="Enters attendance and remarks, and signs this class's reports." />
                    </div>
                    <div class="sm:col-span-2">
                        <input type="hidden" name="is_active" value="0">
                        <x-form.checkbox name="is_active" label="Active (has students this session)" :checked="$schoolClass->is_active" />
                    </div>
                </div>
            </x-card>

            <x-card title="Score formula" description="How CA and exam scores add up for this class. Most classes use the school default.">
                <x-form.select name="assessment_scheme_id" label="Formula"
                               :options="$schemes->mapWithKeys(fn ($scheme) => [$scheme->id => $scheme->name.' · '.$scheme->summary()])"
                               :value="$schoolClass->assessment_scheme_id"
                               :placeholder="'School default'.($defaultScheme ? ' ('.$defaultScheme->name.')' : '')" />
                @if ($schoolClass->exists)
                    <div class="mt-3">
                        @include('admin.schemes._apply-to-active')
                    </div>
                @endif
            </x-card>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <x-button>{{ $schoolClass->exists ? 'Save class' : 'Add class' }}</x-button>
            <x-button variant="ghost" :href="$schoolClass->exists ? route('admin.classes.show', $schoolClass) : route('admin.classes.index')">Cancel</x-button>
        </div>
    </form>
@endsection
