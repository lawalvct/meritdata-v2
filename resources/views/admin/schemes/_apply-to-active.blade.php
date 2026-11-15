{{-- "Also update the active term?" (REBUILD_PLAN §6.1). Earlier terms always keep their copy. --}}
@inject('currentTerm', 'App\Services\CurrentTerm')

@if ($currentTerm->exists())
    <div class="rounded-lg bg-sky-50 px-3 py-2">
        <input type="hidden" name="apply_to_active" value="0">
        <x-form.checkbox name="apply_to_active" :id="'apply_to_active_'.\Illuminate\Support\Str::random(6)" :checked="true"
                         :label="'Also use it for the active term ('.$currentTerm->term()->label.')'" />
        <p class="pl-7.5 text-xs text-slate-600">Locked classes and earlier terms keep the formula they had, so past reports never change.</p>
    </div>
@endif
