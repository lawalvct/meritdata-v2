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
