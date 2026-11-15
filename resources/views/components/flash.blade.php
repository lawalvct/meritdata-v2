{{--
    Session flash messages. Controllers use ->with('status', '…') for success and ->with('error', '…') for problems.
    Success messages fade after a few seconds; errors stay until dismissed.
--}}
@php
    $messages = collect([
        'status' => ['tone' => 'success', 'icon' => 'check-circle', 'classes' => 'border-green-200 bg-green-50 text-green-800'],
        'error' => ['tone' => 'error', 'icon' => 'exclamation-triangle', 'classes' => 'border-red-200 bg-red-50 text-red-800'],
    ])->filter(fn ($style, $key) => session()->has($key));
@endphp

@foreach ($messages as $key => $style)
    <div x-data="{ show: true }"
         @if ($style['tone'] === 'success') x-init="setTimeout(() => show = false, 5000)" @endif
         x-show="show" x-transition.opacity.duration.300ms
         role="{{ $style['tone'] === 'error' ? 'alert' : 'status' }}"
         {{ $attributes->merge(['class' => "mb-4 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {$style['classes']}"]) }}>
        <x-icon :name="$style['icon']" class="mt-0.5" />
        <p class="flex-1">{{ session($key) }}</p>
        <button type="button" @click="show = false" class="-m-1.5 grid size-8 place-items-center rounded-md opacity-70 hover:opacity-100">
            <span class="sr-only">Dismiss</span>
            <x-icon name="x-mark" class="size-4" />
        </button>
    </div>
@endforeach
