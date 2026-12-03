@extends('layouts.app')

@section('title', $classSubject->schoolClass->name.' · '.$classSubject->subject->name)
@section('heading', $classSubject->schoolClass->name.' · '.$classSubject->subject->name)

@php($locked = $classTerm->scores_locked)
@php($isAdministrator = auth()->user()->isAdministrator())

@section('content')
    <x-page-header :back="route('staff.subjects.index', $isAdministrator ? ['class' => $classSubject->school_class_id] : [])" :back-label="$isAdministrator ? 'Score entry' : 'My Subjects'">
        <x-button variant="secondary" :href="route('staff.scores.export', $classSubject)" class="h-10">Download sheet (Excel)</x-button>
    </x-page-header>

    @if ($locked)
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
            <x-icon name="lock-closed" class="mt-0.5" />
            Scores for {{ $classSubject->schoolClass->name }} are locked for {{ $term->label }}. You can look but not change them.
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">Some scores need fixing. They are marked in red below; nothing was saved.</div>
    @endif

    @if ($students->isEmpty())
        <x-card><x-empty icon="users" title="No students on this sheet">
            @if ($classSubject->is_elective) No student is registered for this elective yet. An admin registers them from the class's Electives page.
            @else No students are enrolled in {{ $classSubject->schoolClass->name }} this session. @endif
        </x-empty></x-card>
    @else
        <form method="POST" action="{{ route('staff.scores.update', $classSubject) }}"
              x-data="scoreSheet(@js($components), @js($values), @js($grades))" class="pb-20 md:pb-4">
            @csrf
            @method('PUT')

            <p class="mb-3 text-sm text-slate-600">
                Type a score out of the number shown, or <strong>ABS</strong> (just <kbd class="rounded bg-slate-100 px-1">a</kbd>) if the student was absent. Leave a box blank if it isn't entered yet.
            </p>

            {{-- Column headings (wide screens) --}}
            <div class="hidden items-center gap-3 rounded-t-xl border border-b-0 border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:flex">
                <span class="w-8">#</span><span class="min-w-0 flex-1">Student</span>
                @foreach ($components as $component)
                    <span class="w-24 text-center">{{ $component['label'] }} /{{ (float) $component['max'] }}<br><span class="font-normal normal-case">{{ (float) $component['weight'] }}%</span></span>
                @endforeach
                <span class="w-16 text-right">Total</span><span class="w-12 text-center">Grade</span>
            </div>

            <ul class="flex flex-col gap-3 lg:gap-0 lg:divide-y lg:divide-slate-100 lg:overflow-hidden lg:rounded-b-xl lg:border lg:border-slate-200 lg:bg-white">
                @foreach ($students as $student)
                    <li class="rounded-xl border border-slate-200 bg-white p-3 lg:flex lg:items-center lg:gap-3 lg:rounded-none lg:border-0 lg:px-4 lg:py-2">
                        <span class="hidden w-8 text-sm text-slate-400 lg:block">{{ $loop->iteration }}</span>
                        <div class="mb-2 flex items-baseline justify-between gap-2 lg:mb-0 lg:min-w-0 lg:flex-1">
                            <p class="min-w-0 truncate font-medium text-slate-900">{{ $student->full_name }}</p>
                            <p class="font-mono text-[11px] text-slate-400 lg:hidden">{{ $student->admission_no }}</p>
                        </div>

                        <div @class(['grid gap-2 lg:contents', match (count($components)) { 1 => 'grid-cols-1', 2 => 'grid-cols-2', 3 => 'grid-cols-3', default => 'grid-cols-2 sm:grid-cols-4' }])>
                            @foreach ($components as $component)
                                @php($error = $errors->first("rows.{$student->id}.{$component['key']}"))
                                <label class="block lg:w-24">
                                    <span class="mb-0.5 block truncate text-[11px] font-medium text-slate-500 lg:sr-only">{{ $component['label'] }} /{{ (float) $component['max'] }}</span>
                                    <input type="text" inputmode="decimal" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                           name="rows[{{ $student->id }}][{{ $component['key'] }}]"
                                           x-model="rows[{{ $student->id }}].{{ $component['key'] }}"
                                           @disabled($locked)
                                           aria-label="{{ $student->full_name }}, {{ $component['label'] }}"
                                           :class="invalid({{ $student->id }}, '{{ $component['key'] }}') || @js((bool) $error) ? 'border-red-400 bg-red-50 text-red-800' : 'border-slate-300'"
                                           class="h-11 w-full rounded-lg border px-2 text-center text-base tabular-nums uppercase focus:outline-2 focus:-outline-offset-1 focus:outline-brand-600 disabled:bg-slate-50 disabled:text-slate-500 sm:text-sm">
                                    @if ($error) <span class="mt-0.5 block text-[11px] text-red-600">{{ $error }}</span> @endif
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-sm lg:mt-0 lg:contents lg:border-0 lg:pt-0">
                            <span class="text-slate-500 lg:hidden">Total</span>
                            <span class="flex items-center gap-2 lg:contents">
                                <span class="font-semibold tabular-nums text-slate-900 lg:w-16 lg:text-right" x-text="fmt(total({{ $student->id }}))"></span>
                                <span class="inline-flex min-w-9 justify-center rounded-md bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-800 lg:w-12" x-text="grade(total({{ $student->id }}))"></span>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>

            @unless ($locked)
                <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 border-t border-slate-200 bg-white/95 p-3 backdrop-blur md:sticky md:bottom-0 md:mt-4 md:rounded-xl md:border">
                    <x-button class="w-full md:w-auto">Save all ({{ $students->count() }})</x-button>
                </div>
            @endunless
        </form>

        @unless ($locked)
            <x-card title="Fill in offline" description="Download the Excel sheet, fill it in, and upload it here. Nothing is saved unless every row is valid." class="mt-6 max-w-2xl">
                <form method="POST" action="{{ route('staff.scores.import', $classSubject) }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.csv" required class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800">
                    <x-button variant="secondary" class="shrink-0">Upload sheet</x-button>
                </form>
                @error('file') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </x-card>
        @endunless
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('scoreSheet', (components, rows, grades) => ({
            components, rows, grades,
            read(raw, max) {
                const text = String(raw ?? '').trim();
                if (text === '') return { value: null, absent: false, ok: true };
                if (/^a(bs(ent)?)?$/i.test(text)) return { value: null, absent: true, ok: true };
                const n = Number(text.replace(',', '.'));
                if (Number.isNaN(n) || n < 0 || n > max) return { value: null, absent: false, ok: false };
                return { value: n, absent: false, ok: true };
            },
            invalid(id, key) {
                const c = this.components.find(c => c.key === key);
                return ! this.read(this.rows[id]?.[key], c.max).ok;
            },
            total(id) {
                let entered = false, sum = 0;
                for (const c of this.components) {
                    const r = this.read(this.rows[id]?.[c.key], c.max);
                    if (! r.ok) return null;
                    if (r.absent) { entered = true; continue; }
                    if (r.value !== null) { entered = true; sum += r.value / c.max * c.weight; }
                }
                return entered ? sum : null;
            },
            fmt(t) { return t === null ? '—' : (Math.round(t * 10) / 10).toString() },
            grade(t) {
                if (t === null) return '—';
                const band = this.grades.find(g => t >= g.min);
                return band ? band.grade : '—';
            },
        }));
    });
</script>
@endpush
