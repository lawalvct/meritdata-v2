@extends('layouts.app')

@php($name = $staff->exists ? $user->name : 'Add staff')
@section('title', $name)
@section('heading', $name)

@section('content')
    <x-page-header :back="route('admin.staff.index')" back-label="Staff" />

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            @if ($staff->exists) @method('PUT') @endif

            <x-card title="Details">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-form.input name="name" label="Full name" :value="$user->name" required autofocus /></div>
                    <x-form.input name="title" label="Title" :value="$staff->title" placeholder="Mr, Mrs, Dr" />
                    <x-form.select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female']" :value="$staff->gender" placeholder="Choose…" required />
                    <x-form.input name="staff_no" label="Staff no. (sign-in username)" :value="$staff->staff_no" required />
                    <x-form.select name="role" label="Role" :options="collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])" :value="$user->role" required
                                   hint="Staff teach and enter scores. Admins manage the school." />
                    <x-form.input name="phone" label="Phone" type="tel" inputmode="tel" :value="$user->phone" />
                    <x-form.input name="email" label="Email" type="email" :value="$user->email" />
                    <x-form.input name="qualification" label="Qualification" :value="$staff->qualification" />
                    <x-form.input name="date_joined" label="Date joined" type="date" :value="$staff->date_joined?->format('Y-m-d')" />
                    <div class="sm:col-span-2"><x-form.input name="address" label="Address" :value="$staff->address" /></div>
                    <div class="sm:col-span-2"><x-form.textarea name="guarantor_info" label="Guarantor details" :value="$staff->guarantor_info" rows="2" /></div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700" for="photo">Photo</label>
                        @isset($photo) @if ($photo) <img src="{{ $photo }}" alt="" class="mb-2 size-20 rounded-full object-cover"> @endif @endisset
                        <input id="photo" type="file" name="photo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                        @error('photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($staff->exists)
                        <div class="sm:col-span-2">
                            <input type="hidden" name="is_active" value="0">
                            <x-form.checkbox name="is_active" label="Active (can sign in)" :checked="$user->is_active" />
                        </div>
                    @endif
                </div>
            </x-card>

            <div class="flex flex-wrap gap-2">
                <x-button>{{ $staff->exists ? 'Save staff' : 'Add staff' }}</x-button>
                <x-button variant="ghost" :href="route('admin.staff.index')">Cancel</x-button>
            </div>
        </form>

        @if ($staff->exists)
            <div class="flex flex-col gap-5">
                <x-card title="Teaching assignments" description="The classes and subjects this person teaches. They enter scores only for these."
                        x-data="{ classId: '', classes: @js($classOptions), get subjects() { return (this.classes.find(c => c.id == this.classId)?.subjects ?? []) } }">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Subjects</p>
                    @forelse ($subjectsTaught as $taught)
                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 py-1.5 text-sm first:border-0">
                            <span class="min-w-0 truncate"><span class="font-medium text-slate-900">{{ $taught->subject->name }}</span> <span class="text-slate-500">· {{ $taught->schoolClass->name }}</span></span>
                            <form method="POST" action="{{ route('admin.staff.subjects.destroy', [$staff, $taught]) }}">
                                @csrf @method('DELETE')
                                <button class="grid size-9 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $taught->subject->name }} in {{ $taught->schoolClass->name }}"><x-icon name="x-mark" class="size-4" /></button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No subjects yet.</p>
                    @endforelse

                    <form method="POST" action="{{ route('admin.staff.subjects.store', $staff) }}" class="mt-3 flex flex-col gap-2 rounded-lg bg-slate-50 p-3">
                        @csrf
                        <select x-model="classId" aria-label="Class" class="h-11 rounded-lg border border-slate-300 bg-white px-2 text-base sm:text-sm">
                            <option value="">Choose a class…</option>
                            <template x-for="c in classes" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                        </select>
                        <select name="class_subject_id" :disabled="! classId" aria-label="Subject" class="h-11 rounded-lg border border-slate-300 bg-white px-2 text-base disabled:bg-slate-100 sm:text-sm">
                            <option value="">Choose a subject…</option>
                            <template x-for="s in subjects" :key="s.id"><option :value="s.id" :disabled="s.mine" x-text="s.name + (s.mine ? ' (already theirs)' : (s.teacher ? ' (now ' + s.teacher + ')' : ''))"></option></template>
                        </select>
                        @error('class_subject_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <x-button variant="secondary" class="h-10">Assign subject</x-button>
                        <p class="text-xs text-slate-500">Choosing a subject that already has a teacher replaces that teacher.</p>
                    </form>

                    <p class="mb-1 mt-5 text-xs font-semibold uppercase tracking-wide text-slate-500">Class teacher of</p>
                    @forelse ($classesTaught as $taughtClass)
                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 py-1.5 text-sm first:border-0">
                            <span class="font-medium text-slate-900">{{ $taughtClass->name }}</span>
                            <form method="POST" action="{{ route('admin.staff.class.destroy', [$staff, $taughtClass]) }}">
                                @csrf @method('DELETE')
                                <button class="grid size-9 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove as class teacher of {{ $taughtClass->name }}"><x-icon name="x-mark" class="size-4" /></button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Not a class teacher.</p>
                    @endforelse

                    <form method="POST" action="{{ route('admin.staff.class.store', $staff) }}" class="mt-3 flex gap-2 rounded-lg bg-slate-50 p-3">
                        @csrf
                        <select name="school_class_id" aria-label="Class" class="h-11 min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 text-base sm:text-sm">
                            <option value="">Make class teacher of…</option>
                            <template x-for="c in classes" :key="c.id"><option :value="c.id" :disabled="false" x-text="c.name + (c.teacher ? ' (now ' + c.teacher + ')' : '')"></option></template>
                        </select>
                        <x-button variant="secondary" class="h-11 shrink-0">Assign</x-button>
                    </form>
                </x-card>

                <x-card title="Signature" description="Printed beside this person's remark when they are a class teacher.">
                    <x-signature-field :action="route('admin.staff.signature.update', $staff)" :delete-action="route('admin.staff.signature.destroy', $staff)" :current="$signature" label="Current signature" />
                </x-card>

                <x-card title="Password">
                    <form method="POST" action="{{ route('admin.staff.password', $staff) }}" x-data x-on:submit="if (! confirm('Give this person a new temporary password?')) $event.preventDefault()">
                        @csrf @method('PUT')
                        <p class="mb-3 text-sm text-slate-600">Forgotten password? This sets a new temporary one, shown once on the next screen.</p>
                        <x-button variant="secondary" class="h-10">Reset password</x-button>
                    </form>
                </x-card>
            </div>
        @endif
    </div>
@endsection
