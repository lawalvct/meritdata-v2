@props(['item'])

@php($active = request()->routeIs($item['active']))

<a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
   @class([
       'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
       'bg-white/10 text-white' => $active,
       'text-brand-100 hover:bg-white/5 hover:text-white' => ! $active,
   ])>
    <x-icon :name="$item['icon']" :class="$active ? 'text-sky-brand' : ''" />
    {{ $item['label'] }}
</a>
