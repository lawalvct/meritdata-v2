{{--
    Row under the top bar with an optional back link, description and action buttons.
    <x-page-header back="{{ route('admin.subjects.index') }}" description="…"><x-button>Add</x-button></x-page-header>
--}}
@props(['back' => null, 'backLabel' => 'Back', 'description' => null])

<div {{ $attributes->merge(['class' => 'mb-5 flex flex-wrap items-center justify-between gap-3']) }}>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="-ml-1 inline-flex min-h-9 items-center gap-1 rounded-md px-1 text-sm font-medium text-slate-500 hover:text-slate-900">
                <x-icon name="arrow-left" class="size-4" />
                {{ $backLabel }}
            </a>
        @endif
        @if ($description)
            <p class="max-w-2xl text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
