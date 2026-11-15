{{-- Bottom tab bar on phones (< md). Admins get a "More" tab that opens <x-nav.more-sheet>. --}}
@props(['navigation'])

@php
    $moreActive = collect($navigation['more'])->contains(fn (array $item): bool => request()->routeIs($item['active']));
    $tabClasses = 'relative flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium transition';
@endphp

<nav class="pb-safe-area fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur md:hidden" aria-label="Main">
    <div class="mx-auto flex h-16 max-w-lg items-stretch">
        @foreach ($navigation['tabs'] as $item)
            @php($active = request()->routeIs($item['active']))
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
               @class([$tabClasses, 'text-brand-700' => $active, 'text-slate-500 hover:text-slate-800' => ! $active])>
                @if ($active)
                    <span class="absolute top-0 left-1/2 h-0.5 w-10 -translate-x-1/2 rounded-full bg-brand-700"></span>
                @endif
                <x-icon :name="$item['icon']" class="size-6" />
                <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
            </a>
        @endforeach

        @if ($navigation['hasMoreTab'])
            <button type="button" x-data x-on:click="$dispatch('more-sheet:open')"
                    @class([$tabClasses, 'text-brand-700' => $moreActive, 'text-slate-500 hover:text-slate-800' => ! $moreActive])>
                @if ($moreActive)
                    <span class="absolute top-0 left-1/2 h-0.5 w-10 -translate-x-1/2 rounded-full bg-brand-700"></span>
                @endif
                <x-icon name="ellipsis-horizontal" class="size-6" />
                <span>More</span>
            </button>
        @endif
    </div>
</nav>
