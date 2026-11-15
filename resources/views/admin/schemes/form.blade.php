@extends('layouts.app')

@section('title', $scheme->exists ? $scheme->name : 'New formula')
@section('heading', $scheme->exists ? $scheme->name : 'New formula')

@php
    $saved = collect($scheme->components ?? [])->keyBy('key');
    $defaults = ['ca1' => '1st CA', 'ca2' => '2nd CA', 'ca3' => '3rd CA', 'exam' => 'Exam'];
    $slots = collect(\App\Services\ScoreFormula::SLOTS)->map(fn ($slot) => [
        'key' => $slot,
        'label' => old("components.{$slot}.label", $saved[$slot]['label'] ?? $defaults[$slot]),
        'max' => old("components.{$slot}.max", $saved[$slot]['max'] ?? 0),
        'weight' => old("components.{$slot}.weight", $saved[$slot]['weight'] ?? 0),
    ])->values();
    $termWeights = old('term_weights', $scheme->term_weights ?? ['1' => 1, '2' => 1, '3' => 1]);
@endphp

@section('content')
    <x-page-header :back="route('admin.schemes.index')" back-label="Score formulas" />

    <form method="POST" action="{{ $scheme->exists ? route('admin.schemes.update', $scheme) : route('admin.schemes.store') }}"
          class="grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]"
          x-data="{
              slots: @js($slots),
              samples: { ca1: 0.75, ca2: 0.7, ca3: 0.8, exam: 0.72 },
              get totalWeight() { return this.slots.reduce((sum, s) => sum + (Number(s.weight) || 0), 0) },
              get enabled() { return this.slots.filter(s => Number(s.weight) > 0 && Number(s.max) > 0) },
              sample(s) { return Math.round(Number(s.max) * this.samples[s.key]) },
              share(s) { return this.sample(s) / Number(s.max) * Number(s.weight) },
              fmt(n) { return String(Math.round(n * 10) / 10) },
          }">
        @csrf
        @if ($scheme->exists)
            @method('PUT')
        @endif

        <div class="flex flex-col gap-5">
            <x-card>
                <x-form.input name="name" label="Formula name" :value="$scheme->name" placeholder="e.g. Nursery 40/60" required />
            </x-card>

            <x-card title="Columns" description="Teachers type each score “out of” its value; the system scales it to its weight. Set a weight to 0 to hide a column.">
                @if ($errors->has('components') || $errors->has('components.*'))
                    <ul class="mb-4 list-inside list-disc rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                        @foreach (collect($errors->get('components'))->merge($errors->get('components.*'))->flatten()->unique() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="hidden grid-cols-[minmax(0,1fr)_6.5rem_6.5rem] gap-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:grid">
                    <span>Column label</span><span>Out of</span><span>Weight %</span>
                </div>

                <div class="flex flex-col gap-3">
                    <template x-for="slot in slots" :key="slot.key">
                        <div class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-[minmax(0,1fr)_6.5rem_6.5rem] sm:gap-3 sm:border-0 sm:p-0"
                             :class="Number(slot.weight) > 0 ? '' : 'opacity-60'">
                            <label class="col-span-2 sm:col-span-1">
                                <span class="mb-1 block text-xs font-medium text-slate-500 sm:sr-only" x-text="slot.key === 'exam' ? 'Exam label' : 'CA label'"></span>
                                <input type="text" maxlength="30" x-model="slot.label" :name="`components[${slot.key}][label]`"
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                            </label>
                            <label>
                                <span class="mb-1 block text-xs font-medium text-slate-500 sm:sr-only">Out of</span>
                                <input type="number" min="0" max="1000" step="0.5" inputmode="decimal" x-model="slot.max" :name="`components[${slot.key}][max]`"
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                            </label>
                            <label>
                                <span class="mb-1 block text-xs font-medium text-slate-500 sm:sr-only">Weight %</span>
                                <input type="number" min="0" max="100" step="0.5" inputmode="decimal" x-model="slot.weight" :name="`components[${slot.key}][weight]`"
                                       class="h-11 w-full rounded-lg border border-slate-300 px-3 text-base focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 sm:text-sm">
                            </label>
                        </div>
                    </template>
                </div>

                <p class="mt-4 flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium"
                   :class="Math.abs(totalWeight - 100) < 0.001 ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800'">
                    <span>Weights add up to</span>
                    <span class="tabular-nums" x-text="fmt(totalWeight) + '%'"></span>
                </p>
            </x-card>

            <x-card title="3rd-term cumulative" description="How much each term counts in the end-of-session average. Terms a student missed are left out and the rest re-balanced.">
                <div class="grid grid-cols-3 gap-3">
                    @foreach (['1' => '1st term', '2' => '2nd term', '3' => '3rd term'] as $number => $label)
                        <x-form.input :name="'term_weights['.$number.']'" :label="$label" type="number" min="0" max="10" step="0.5" inputmode="decimal"
                                      :value="$termWeights[$number] ?? 1" required />
                    @endforeach
                </div>
                @error('term_weights')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </x-card>

            @if ($scheme->exists && ($usage ?? 0) > 0)
                @include('admin.schemes._apply-to-active')
            @endif
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <x-card title="Example">
                <template x-if="enabled.length && Math.abs(totalWeight - 100) < 0.001">
                    <div class="text-sm">
                        <ul class="divide-y divide-slate-100">
                            <template x-for="slot in enabled" :key="slot.key">
                                <li class="flex justify-between gap-3 py-2">
                                    <span class="text-slate-600"><span x-text="slot.label"></span>: <span class="tabular-nums" x-text="sample(slot) + '/' + fmt(Number(slot.max))"></span></span>
                                    <span class="font-medium tabular-nums text-slate-900" x-text="fmt(share(slot))"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-2 flex justify-between border-t-2 border-slate-200 pt-2 font-semibold text-slate-900">
                            <span>Subject total</span>
                            <span class="tabular-nums" x-text="fmt(enabled.reduce((sum, s) => sum + share(s), 0)) + ' / 100'"></span>
                        </p>
                        <p class="mt-3 text-xs text-slate-500">A column marked ABS counts as 0. A subject with every column blank isn't counted.</p>
                    </div>
                </template>
                <p x-show="! enabled.length || Math.abs(totalWeight - 100) >= 0.001" class="text-sm text-slate-500">
                    The example appears once the weights add up to 100%.
                </p>
            </x-card>

            <div class="mt-5 flex flex-wrap gap-2">
                <x-button class="w-full sm:w-auto">{{ $scheme->exists ? 'Save formula' : 'Create formula' }}</x-button>
                <x-button variant="ghost" :href="route('admin.schemes.index')">Cancel</x-button>
            </div>
        </aside>
    </form>
@endsection
