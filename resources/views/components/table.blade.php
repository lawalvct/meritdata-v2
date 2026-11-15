{{--
    Responsive table: a table on md+, stacked cards on phones.
    <x-table>
        <x-slot:head><th>Name</th><th>Code</th><th></th></x-slot:head>
        <tr><td class="cell-title">Mathematics</td><td data-label="Code">MTH</td><td class="cell-actions">…</td></tr>
    </x-table>
--}}
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs']) }}>
    <table class="rtable">
        @isset($head)
            <thead><tr>{{ $head }}</tr></thead>
        @endisset
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
