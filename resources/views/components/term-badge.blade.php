@if ($term)
    <span class="inline-flex shrink-0 items-center rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800 ring-1 ring-brand-600/15"
          title="Active term: {{ $term->label }}">
        <span class="sm:hidden">{{ $shortSession() }} · {{ str_replace(' Term', '', $term->name) }}</span>
        <span class="hidden sm:inline">{{ $shortSession() }} · {{ $term->name }}</span>
    </span>
@else
    <a href="{{ route('admin.sessions.index') }}"
       class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20 hover:bg-amber-100">
        <x-icon name="exclamation-triangle" class="size-4" />
        <span class="hidden sm:inline">Set the active term</span>
        <span class="sm:hidden">No term</span>
    </a>
@endif
