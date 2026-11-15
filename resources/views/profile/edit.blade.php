@extends('layouts.app')

@section('title', 'My profile')
@section('heading', 'My profile')

@section('content')
    <div class="grid gap-5 lg:grid-cols-2">
        <x-card title="Account">
            <div class="flex items-center gap-4">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-brand-100 text-lg font-semibold text-brand-800">{{ $user->initials }}</span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $user->name }}</p>
                    <x-badge color="brand" class="mt-1">{{ $user->role->label() }}</x-badge>
                </div>
            </div>

            <dl class="mt-5 divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Username</dt>
                    <dd class="truncate font-medium text-slate-900">{{ $user->username }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Email</dt>
                    <dd class="truncate font-medium text-slate-900">{{ $user->email ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Phone</dt>
                    <dd class="truncate font-medium text-slate-900">{{ $user->phone ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Last sign-in</dt>
                    <dd class="font-medium text-slate-900">{{ $user->last_login_at?->format('j M Y, g:i a') ?? '—' }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-slate-500">To change these details, contact the school office.</p>
        </x-card>

        @if ($staff)
            <x-card title="My signature" description="Printed beside your remark on the report cards of the class you teach." class="lg:col-span-2">
                <x-signature-field :action="route('profile.signature.update')" :delete-action="route('profile.signature.destroy')" :current="$signature" label="Current signature" class="max-w-xl" />
            </x-card>
        @endif

        <x-card title="Change password" description="You'll stay signed in on this device.">
            <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')

                <x-form.password name="current_password" label="Current password" bag="updatePassword" autocomplete="current-password" required />
                <x-form.password name="password" label="New password" bag="updatePassword" autocomplete="new-password" hint="At least 6 characters." required />
                <x-form.password name="password_confirmation" label="Type the new password again" bag="updatePassword" autocomplete="new-password" required />

                <div>
                    <x-button>Update password</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
