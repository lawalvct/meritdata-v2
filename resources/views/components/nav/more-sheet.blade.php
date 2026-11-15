{{-- Slide-up "More" sheet on phones: secondary admin screens plus account actions. --}}
@props(['navigation'])

<div x-data="{ open: false }"
     x-on:more-sheet:open.window="open = true"
     x-on:keydown.escape.window="open = false"
     x-show="open" x-cloak
     class="fixed inset-0 z-40 md:hidden"
     role="dialog" aria-modal="true" aria-labelledby="more-sheet-title">

    <div x-show="open" x-transition.opacity x-on:click="open = false" class="absolute inset-0 bg-slate-900/40"></div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         class="pb-safe-area absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white shadow-xl">

        <div class="sticky top-0 flex items-center justify-between bg-white px-4 pt-3 pb-2">
            <span class="absolute top-2 left-1/2 h-1 w-10 -translate-x-1/2 rounded-full bg-slate-300"></span>
            <h2 id="more-sheet-title" class="pt-2 text-base font-semibold text-slate-900">More</h2>
            <button type="button" x-on:click="open = false" class="mt-1 grid size-11 place-items-center rounded-full text-slate-500 hover:bg-slate-100">
                <span class="sr-only">Close</span>
                <x-icon name="x-mark" class="size-6" />
            </button>
        </div>

        @if ($navigation['more'])
            <ul class="grid grid-cols-3 gap-2 px-4 pb-4">
                @foreach ($navigation['more'] as $item)
                    @php($active = request()->routeIs($item['active']))
                    <li>
                        <a href="{{ route($item['route']) }}" x-on:click="open = false"
                           @class([
                               'flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-xl p-2 text-center text-xs font-medium',
                               'bg-brand-50 text-brand-800' => $active,
                               'bg-slate-50 text-slate-700 hover:bg-slate-100' => ! $active,
                           ])>
                            <x-icon :name="$item['icon']" class="size-6" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="border-t border-slate-100 px-2 py-2">
            <a href="{{ route('profile.edit') }}" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="user-circle" class="size-6 text-slate-400" />
                My profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-12 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">
                    <x-icon name="arrow-right-start-on-rectangle" class="size-6" />
                    Sign out
                </button>
            </form>
        </div>
    </div>
</div>
