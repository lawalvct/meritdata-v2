{{-- <x-form.textarea name="address" label="Address" :value="$address" rows="3" /> --}}
@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'bag' => 'default'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '_', $key));
    $error = $errors->getBag($bag)->first($key);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <textarea id="{{ $id }}" name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->merge(['rows' => 3])->class([
            'block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 shadow-xs placeholder:text-slate-400 focus:outline-2 focus:-outline-offset-1 sm:text-sm',
            'border-slate-300 focus:outline-brand-600' => ! $error,
            'border-red-400 focus:outline-red-600' => $error,
        ]) }}>{{ old($key, $value) }}</textarea>

    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
