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

            <x-card title="Logo and school stamp">
                <p class="text-sm text-slate-500">Uploading a new logo and the school stamp arrives with signature uploads.</p>
            </x-card>
        </div>

        <div class="lg:col-span-2">
            <x-button>Save settings</x-button>
        </div>
    </form>
@endsection
