@extends('layouts.app')

@section('title', 'Staff')
@section('heading', 'Staff')

@section('content')
    <x-page-header description="Open a person to manage their assignments, signature or password. Only unused accounts can be deleted.">
        <x-button :href="route('admin.staff.create')">Add staff</x-button>
    </x-page-header>

    <form method="GET" class="mb-4 max-w-md">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search name, phone or staff no." aria-label="Search staff"
               class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
    </form>

    @if ($staff->isEmpty())
        <x-card><x-empty icon="briefcase" title="No staff found">Add the school's teachers so they can be given classes and subjects.</x-empty></x-card>
    @else
        <x-table>
            <x-slot:head>
                <th>Name</th><th>Staff no.</th><th>Role</th><th>Phone</th><th>Signature</th><th>Status</th><th></th>
            </x-slot:head>
            @foreach ($staff as $member)
                <tr @class(['opacity-60' => ! $member->user->is_active])>
                    <td class="cell-title">{{ $member->title }} {{ $member->user->name }}</td>
                    <td data-label="Staff no."><span class="font-mono text-xs">{{ $member->staff_no }}</span></td>
                    <td data-label="Role">{{ $member->user->role->label() }}</td>
                    <td data-label="Phone">{{ $member->user->phone ?? '—' }}</td>
                    <td data-label="Signature">
                        @if ($member->signature_path) <x-badge color="green">Saved</x-badge> @else <span class="text-slate-400">—</span> @endif
                    </td>
                    <td data-label="Status">
                        @if ($member->user->is_active) <x-badge color="green">Active</x-badge> @else <x-badge>Inactive</x-badge> @endif
                    </td>
                    <td class="cell-actions">
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-button variant="secondary" :href="route('admin.staff.edit', $member)" class="h-9">Open</x-button>
                            @if ($loginSlipIds->has($member->id))
                                <x-button variant="secondary" :href="route('admin.staff.slips.show', $member)" class="h-9">Login PDF</x-button>
                            @endif
                            @if ($deletableIds->has($member->id))
                                <form method="POST" action="{{ route('admin.staff.destroy', $member) }}"
                                      x-data x-on:submit="if (! confirm(@js("Delete {$member->user->name} and their login?"))) $event.preventDefault()">
                                    @csrf
                                    @method('DELETE')
                                    <x-button variant="ghost" class="text-red-700 hover:bg-red-50 hover:text-red-800">Delete</x-button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
