{{-- Avatar button in the top bar with a small account menu. --}}
@php($user = auth()->user())

<div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative">
    <button type="button" x-on:click="open = !open" :aria-expanded="open" aria-haspopup="menu"
            class="flex items-center gap-2 rounded-full p-0.5 hover:ring-4 hover:ring-brand-50 focus-visible:outline-2 focus-visible:outline-brand-600">
        <span class="sr-only">Account menu</span>
        <span class="grid size-9 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800">{{ $user->initials }}</span>
    </button>

    <div x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-40 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg" role="menu">
        <div class="border-b border-slate-100 px-4 py-3">
            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ $user->role->label() }} · {{ $user->username }}</p>
        </div>
        <a href="{{ route('profile.edit') }}" role="menuitem" class="flex min-h-11 items-center gap-3 px-4 text-sm text-slate-700 hover:bg-slate-50">
            <x-icon name="user-circle" class="text-slate-400" />
            My profile
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem" class="flex min-h-11 w-full items-center gap-3 px-4 text-sm text-red-700 hover:bg-red-50">
                <x-icon name="arrow-right-start-on-rectangle" />
                Sign out
            </button>
        </form>
    </div>
</div>
