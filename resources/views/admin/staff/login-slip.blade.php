@extends('layouts.app')

@section('title', 'Staff login PDF')
@section('heading', 'Staff login PDF')

@section('content')
    <x-page-header :back="route('admin.staff.index')" back-label="Staff" />

    <x-card :title="$user->name" class="max-w-xl">
        <p class="text-sm text-slate-600">Sign-in username <span class="ml-1 font-mono font-semibold text-slate-900">{{ $user->username }}</span></p>
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Generating a PDF replaces the current password with a new temporary password. The staff member must change it when they sign in.
        </p>
        <form method="POST" action="{{ route('admin.staff.slips.store', $staff) }}" class="mt-4">
            @csrf
            <x-button>Generate and download PDF</x-button>
        </form>
    </x-card>
@endsection
