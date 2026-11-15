@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <h1 class="text-xl font-bold text-slate-900">Sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Students, parents and staff use the details on their login slip.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col gap-4">
        @csrf

        <x-form.input name="login" label="Email, phone or admission no." autocomplete="username"
                      autocapitalize="none" spellcheck="false" required autofocus
                      placeholder="e.g. MSDL/2026/0001" />

        <x-form.password name="password" label="Password" autocomplete="current-password" required />

        <x-form.checkbox name="remember" label="Keep me signed in on this device" />

        <x-button class="w-full">Sign in</x-button>
    </form>

    <p class="mt-6 text-center text-xs text-slate-500">
        Forgot your password? Ask the school office to reset it.
    </p>
@endsection

@section('below')
    <a href="{{ route('site.home') }}" class="inline-flex min-h-11 items-center gap-1.5 hover:text-white">
        <x-icon name="arrow-left" class="size-4" />
        Back to the school website
    </a>
@endsection
