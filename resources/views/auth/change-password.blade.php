@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <span class="grid size-11 place-items-center rounded-full bg-brand-50 text-brand-700">
        <x-icon name="lock-closed" class="size-6" />
    </span>
    <h1 class="mt-4 text-xl font-bold text-slate-900">Choose a new password</h1>
    <p class="mt-1 text-sm text-slate-500">
        Hi {{ auth()->user()->name }}, you signed in with a temporary password.
        Pick your own to continue. Use at least 6 characters.
    </p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-form.password name="password" label="New password" bag="updatePassword" autocomplete="new-password" required autofocus />
        <x-form.password name="password_confirmation" label="Type it again" bag="updatePassword" autocomplete="new-password" required />

        <x-button class="w-full">Save and continue</x-button>
    </form>
@endsection

@section('below')
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="inline-flex min-h-11 items-center hover:text-white">Not you? Sign out</button>
    </form>
@endsection
