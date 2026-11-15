{{-- <x-form.password name="password" label="Password" autocomplete="current-password" /> with a show/hide toggle. --}}
@props(['name', 'label' => null, 'hint' => null, 'bag' => 'default'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '_', $key));
    $error = $errors->getBag($bag)->first($key);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div x-data="{ visible: false }">
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            :type="visible ? 'text' : 'password'"
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block h-11 w-full rounded-lg border bg-white pl-3 pr-12 text-base text-slate-900 shadow-xs placeholder:text-slate-400 focus:outline-2 focus:-outline-offset-1 sm:text-sm',
                'border-slate-300 focus:outline-brand-600' => ! $error,
                'border-red-400 focus:outline-red-600' => $error,
            ]) }}
        >
        <button type="button" @click="visible = !visible"
                class="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-r-lg text-slate-400 hover:text-slate-600"
                :aria-label="visible ? 'Hide password' : 'Show password'">
            <x-icon name="eye" class="size-5" x-show="!visible" />
            <x-icon name="eye-slash" class="size-5" x-show="visible" x-cloak />
        </button>
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
