{{-- <x-badge color="green">Visible</x-badge> · colors: gray, brand, sky, green, amber, red --}}
@props(['color' => 'gray'])

@php
    $palette = match ($color) {
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'green' => 'bg-green-50 text-green-700 ring-green-600/20',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20',
        default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {$palette}"]) }}>
    {{ $slot }}
</span>
