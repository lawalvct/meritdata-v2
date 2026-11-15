{{-- <x-form.checkbox name="remember" label="Keep me signed in" /> --}}
@props(['name', 'label', 'checked' => false, 'value' => '1'])

@php($id = $attributes->get('id', $name))

<label for="{{ $id }}" class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-slate-700">
    <input id="{{ $id }}" name="{{ $name }}" type="checkbox" value="{{ $value }}" @checked(old($name, $checked))
           {{ $attributes->except('id')->merge(['class' => 'size-5 rounded border-slate-300 text-brand-700 accent-brand-700 focus:outline-2 focus:outline-offset-2 focus:outline-brand-600']) }}>
    <span>{{ $label }}</span>
</label>
