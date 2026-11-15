@extends('layouts.app')

@php($title = $student->exists ? 'Edit '.$student->full_name : 'Add student')
@section('title', $title)
@section('heading', $title)

@section('content')
    <x-page-header :back="$student->exists ? route('admin.students.show', $student) : route('admin.students.index')" :back-label="$student->exists ? $student->full_name : 'Students'" />

    <form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" enctype="multipart/form-data" class="max-w-4xl">
        @csrf
        @if ($student->exists) @method('PUT') @endif

        <div class="flex flex-col gap-5">
            <x-card title="Student">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.input name="last_name" label="Surname" :value="$student->last_name" required autofocus />
                    <x-form.input name="first_name" label="First name" :value="$student->first_name" required />
                    <x-form.input name="middle_name" label="Middle name" :value="$student->middle_name" />
                    <x-form.select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female']" :value="$student->gender" placeholder="Choose…" required />
                    <x-form.input name="date_of_birth" label="Date of birth" type="date" :value="$student->date_of_birth?->format('Y-m-d')" />
                    <x-form.select name="school_class_id" label="Class this session" :options="$classes" :value="$classId" placeholder="Choose a class…" required />
                    @if ($student->exists)
                        <x-form.select name="status" label="Status" :options="['active' => 'Active', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn']" :value="$student->status" required />
                    @endif
                    <x-form.input name="admitted_on" label="Admitted on" type="date" :value="$student->admitted_on?->format('Y-m-d')" />
                    <x-form.input name="religion" label="Religion" :value="$student->religion" />
                    <x-form.input name="blood_group" label="Blood group" :value="$student->blood_group" />
                    <x-form.input name="genotype" label="Genotype" :value="$student->genotype" />
                    <x-form.input name="state_of_origin" label="State of origin" :value="$student->state_of_origin" />
                    <x-form.input name="lga" label="LGA" :value="$student->lga" />
                    <div class="sm:col-span-3"><x-form.input name="address" label="Home address" :value="$student->address" /></div>
                    <div class="sm:col-span-3">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700" for="photo">Photo</label>
                        @isset($photo) @if ($photo) <img src="{{ $photo }}" alt="" class="mb-2 size-20 rounded-full object-cover"> @endif @endisset
                        <input id="photo" type="file" name="photo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                        @error('photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </x-card>

            <x-card title="Parent or guardian" description="The parent signs in with their phone number. One parent account sees every child linked to the same phone.">
                @php($guardian = $guardian ?? null)
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="guardian_name" label="Name" :value="$guardian?->name" />
                    <x-form.input name="guardian_phone" label="Phone" type="tel" inputmode="tel" :value="$guardian?->phone" hint="e.g. 0803 123 4567" />
                    <x-form.input name="guardian_email" label="Email" type="email" :value="$guardian?->email" />
                    <x-form.select name="relationship" label="Relationship" :options="['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian']" :value="$guardian?->pivot?->relationship" placeholder="Choose…" />
                </div>
            </x-card>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <x-button>{{ $student->exists ? 'Save student' : 'Add student' }}</x-button>
            <x-button variant="ghost" :href="$student->exists ? route('admin.students.show', $student) : route('admin.students.index')">Cancel</x-button>
        </div>
    </form>
@endsection
