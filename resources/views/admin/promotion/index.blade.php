@extends('layouts.app')

@section('title', 'Promotion')
@section('heading', 'Promotion')

@section('content')
    <x-page-header description="End of session: decide what happens to each student. Their old class stays on record; promotion only adds the new session's class.">
        <form method="GET" x-data x-on:change="window.location = $event.target.value" class="contents">
            <select aria-label="Session to promote from" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                @foreach ($sessions as $option)
                    <option value="{{ route('admin.promotion.index', $option) }}" @selected($option->is($session))>From {{ $option->name }}</option>
                @endforeach
            </select>
        </form>
    </x-page-header>

    <ol class="mb-5 grid gap-2 text-sm sm:grid-cols-3">
        <li class="rounded-xl border p-3 {{ $target ? 'border-green-200 bg-green-50 text-green-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
            <strong>1. New session</strong><br>
            @if ($target) {{ $target->name }} exists. @else Create the next session first. <a href="{{ route('admin.sessions.create') }}" class="font-semibold underline">New session</a> @endif
        </li>
        <li class="rounded-xl border border-slate-200 bg-white p-3"><strong>2. Promote</strong><br>Check the suggestions below and submit.</li>
        <li class="rounded-xl border border-slate-200 bg-white p-3"><strong>3. Set active</strong><br>Tick the box at the bottom to switch to the new 1st Term.</li>
    </ol>

    @if ($groups->isEmpty())
        <x-card><x-empty icon="users" title="No students to promote">No active students are enrolled in {{ $session->name }}.</x-empty></x-card>
    @elseif ($target)
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.promotion.store', $session) }}" class="pb-24 md:pb-4">
            @csrf
            <input type="hidden" name="target_id" value="{{ $target->id }}">

            <p class="mb-3 text-sm text-slate-600">Promoting into <strong>{{ $target->name }}</strong>. Suggestions use the end-of-session average against the pass mark ({{ rtrim(rtrim(number_format($pass, 1), '0'), '.') }}%).</p>

            <div class="flex flex-col gap-5">
                @foreach ($groups as $group)
                    <x-card :title="$group['class']->name" :description="$group['rows']->count().' students · normally moves to '.($group['class']->nextClass?->name ?? 'nothing (graduating class)')">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($group['rows'] as $row)
                                @php($enrollment = $row['enrollment'])
                                @php($id = $enrollment->student_id)
                                @php($done = $enrollment->outcome !== null)
                                <li class="py-3 lg:flex lg:items-center lg:gap-3" x-data="{ action: @js(old("decisions.$id.action", $row['suggestion']['action'])) }">
                                    <div class="min-w-0 lg:flex-1">
                                        <p class="truncate font-medium text-slate-900">{{ $enrollment->student->full_name }}</p>
                                        <p class="text-xs text-slate-500">
                                            @if ($row['average'] !== null) Average {{ number_format($row['average'], 1) }}% @else <span class="text-amber-700">No results to base a suggestion on</span> @endif
                                        </p>
                                    </div>

                                    @if ($done)
                                        <x-badge class="mt-2 lg:mt-0" color="green">Done: {{ $enrollment->outcome }}</x-badge>
                                    @else
                                        <div class="mt-2 grid grid-cols-2 gap-2 lg:mt-0 lg:flex">
                                            <select name="decisions[{{ $id }}][action]" x-model="action" aria-label="Action for {{ $enrollment->student->full_name }}"
                                                    class="h-11 rounded-lg border border-slate-300 bg-white px-2 text-base sm:text-sm lg:w-36">
                                                <option value="promote">Promote</option>
                                                <option value="repeat">Repeat</option>
                                                <option value="graduate">Graduate</option>
                                                <option value="withdraw">Withdraw</option>
                                            </select>
                                            <select name="decisions[{{ $id }}][class_id]" x-show="action === 'promote'" :disabled="action !== 'promote'" aria-label="New class for {{ $enrollment->student->full_name }}"
                                                    class="h-11 rounded-lg border border-slate-300 bg-white px-2 text-base sm:text-sm lg:w-40">
                                                @foreach ($classes as $classId => $className)
                                                    <option value="{{ $classId }}" @selected((int) old("decisions.$id.class_id", $row['suggestion']['class_id'] ?? $group['class']->next_class_id) === $classId)>{{ $className }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                @endforeach
            </div>

            <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 flex flex-col gap-2 border-t border-slate-200 bg-white/95 p-3 backdrop-blur md:sticky md:bottom-0 md:mt-4 md:flex-row md:items-center md:rounded-xl md:border">
                <x-form.checkbox name="activate" :checked="true" :label="'Make '.$target->name.' 1st Term the active term'" />
                <x-button class="w-full md:ml-auto md:w-auto">Promote students</x-button>
            </div>
        </form>
    @endif
@endsection
