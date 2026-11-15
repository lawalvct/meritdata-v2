@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
    <x-settings-nav />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-5 lg:grid-cols-2">
        @csrf
        @method('PUT')

        <x-card title="School details" description="Shown on the website, the portal and report cards.">
            <div class="flex flex-col gap-4">
                <x-form.input name="name" label="School name" :value="$school['name']" required />
                <x-form.input name="short_name" label="Short name" :value="$school['short_name']" hint="Used in the portal's page titles." required />
                <x-form.input name="motto" label="Motto" :value="$school['motto']" />
                <x-form.textarea name="address" label="Address" :value="$school['address']" rows="2" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="email" label="Email" type="email" :value="$school['email']" />
                    <x-form.input name="phones" label="Phone numbers" :value="implode(', ', $school['phones'] ?? [])" hint="Separate with commas." />
                </div>
            </div>
        </x-card>

        <div class="flex flex-col gap-5">
            <x-card title="Results">
                <div class="flex flex-col gap-4">
                    <div>
                        <input type="hidden" name="show_position" value="0">
                        <x-form.checkbox name="show_position" label="Show class position on report cards" :checked="$school['show_position']" />
                    </div>
                    <x-form.input name="promotion_pass_mark" label="Promotion pass mark (%)" type="number" step="0.5" min="0" max="100"
                                  :value="$school['promotion_pass_mark']" inputmode="decimal"
                                  hint="Students with a cumulative average at or above this are suggested for promotion." required />
                </div>
            </x-card>

            <x-card title="Admission numbers">
                <x-form.input name="admission_prefix" label="Prefix" :value="$school['admission_prefix']" autocapitalize="characters"
                              hint="New students get numbers like {{ $school['admission_prefix'] }}/{{ now()->year }}/0001." required />
            </x-card>

        </div>

        <div class="lg:col-span-2">
            <x-button>Save settings</x-button>
        </div>
    </form>

    <x-card title="Logo and school stamp" description="The logo shows on the website and sign-in page. The optional stamp is printed at the bottom of report cards." class="mt-5">
        <form method="POST" action="{{ route('admin.settings.branding.update') }}" enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <div>
                <p class="mb-1.5 text-sm font-medium text-slate-700">Logo</p>
                <img src="{{ asset($school['logo']) }}" alt="Current logo" class="mb-2 size-20 rounded-lg border border-slate-200 bg-white p-1 object-contain">
                <input type="file" name="logo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                @error('logo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <p class="mb-1.5 text-sm font-medium text-slate-700">School stamp</p>
                @if ($stamp) <img src="{{ $stamp }}" alt="Current stamp" class="mb-2 max-h-20 rounded-lg border border-slate-200 bg-white p-1"> @else <p class="mb-2 text-sm text-slate-500">No stamp uploaded.</p> @endif
                <input type="file" name="stamp" accept="image/png,image/jpeg" class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                @error('stamp') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2"><x-button variant="secondary">Upload</x-button></div>
        </form>
        @if ($stamp)
            <form method="POST" action="{{ route('admin.settings.branding.stamp.destroy') }}" class="mt-3" x-data x-on:submit="if (! confirm('Remove the school stamp?')) $event.preventDefault()">
                @csrf @method('DELETE')
                <button type="submit" class="min-h-10 text-sm font-medium text-red-700 hover:text-red-900">Remove stamp</button>
            </form>
        @endif
    </x-card>
@endsection
