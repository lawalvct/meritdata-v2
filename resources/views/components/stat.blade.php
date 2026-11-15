{{-- <x-stat label="Students" :value="412" icon="users" hint="Active this session" /> --}}
@props(['label', 'value', 'icon' => null, 'hint' => null])

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs']) }}>
    @if ($icon)
        <span class="hidden size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-700 sm:grid">
            <x-icon :name="$icon" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="truncate text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <p class="text-2xl font-semibold tabular-nums text-slate-900">{{ $value }}</p>
        @if ($hint)
            <p class="truncate text-xs text-slate-500">{{ $hint }}</p>
        @endif
    </div>
</div>
