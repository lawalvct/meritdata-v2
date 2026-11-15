{{-- Empty state: <x-empty icon="users" title="No students yet">Add your first student…<x-slot:action>…</x-slot:action></x-empty> --}}
@props(['icon' => 'information-circle', 'title'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-4 py-10 text-center']) }}>
    <span class="grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <h3 class="mt-3 font-semibold text-slate-900">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
