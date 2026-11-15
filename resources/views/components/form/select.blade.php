{{--
    <x-form.select name="section_id" label="Section" :options="$sections->pluck('name', 'id')" :value="$class->section_id" placeholder="Choose…" />
    $options is value => label.
--}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'bag' => 'default'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '_', $key));
    $error = $errors->getBag($bag)->first($key);
    $selected = (string) old($key, $value instanceof \BackedEnum ? $value->value : $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class([
            'block h-11 w-full rounded-lg border bg-white px-3 text-base text-slate-900 shadow-xs focus:outline-2 focus:-outline-offset-1 sm:text-sm',
            'border-slate-300 focus:outline-brand-600' => ! $error,
            'border-red-400 focus:outline-red-600' => $error,
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
