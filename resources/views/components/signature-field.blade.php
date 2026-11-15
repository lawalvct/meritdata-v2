{{--
    Upload or draw a signature (REBUILD_PLAN §8.5).
    <x-signature-field :action="route(...)" :delete-action="route(...)" :current="$dataUri" label="My signature" />
    $current is a data URI of the saved image (or null). Drawn signatures are posted as signature_data.
--}}
@props(['action', 'deleteAction' => null, 'current' => null, 'label' => 'Signature'])

<div x-data="{
        mode: 'upload', drawing: false, drawn: false, preview: null,
        ctx() { return this.$refs.pad.getContext('2d') },
        start(e) { this.drawing = true; const c = this.ctx(); const p = this.pos(e); c.beginPath(); c.moveTo(p.x, p.y) },
        move(e) { if (! this.drawing) return; const c = this.ctx(); const p = this.pos(e); c.lineTo(p.x, p.y); c.stroke(); this.drawn = true },
        stop() { this.drawing = false },
        pos(e) { const r = this.$refs.pad.getBoundingClientRect(); return { x: (e.clientX - r.left) * (this.$refs.pad.width / r.width), y: (e.clientY - r.top) * (this.$refs.pad.height / r.height) } },
        clear() { this.ctx().clearRect(0, 0, this.$refs.pad.width, this.$refs.pad.height); this.drawn = false },
        init() { const c = this.ctx(); c.lineWidth = 4; c.lineCap = 'round'; c.lineJoin = 'round'; c.strokeStyle = '#111827' },
        beforeSubmit() { if (this.mode === 'draw') { this.$refs.data.value = this.drawn ? this.$refs.pad.toDataURL('image/png') : '' } else { this.$refs.data.value = '' } },
        pick(e) { const f = e.target.files[0]; this.preview = f ? URL.createObjectURL(f) : null },
     }"
     {{ $attributes->merge(['class' => 'flex flex-col gap-4']) }}>

    <div>
        <p class="mb-1.5 text-sm font-medium text-slate-700">{{ $label }}</p>
        <div class="flex min-h-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white p-3">
            @if ($current)
                <img src="{{ $current }}" alt="Saved signature" class="max-h-20 max-w-full">
            @else
                <span class="text-sm text-slate-500">None saved yet. The report shows a blank signature line.</span>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" x-on:submit="beforeSubmit()" class="flex flex-col gap-3">
        @csrf
        @method('PUT')
        <input type="hidden" name="signature_data" x-ref="data">

        <div class="inline-flex w-fit rounded-lg bg-slate-100 p-1 text-sm font-medium" role="tablist">
            <button type="button" role="tab" x-on:click="mode = 'upload'" :class="mode === 'upload' ? 'bg-white text-brand-800 shadow-xs' : 'text-slate-600'" class="min-h-10 rounded-md px-4">Upload</button>
            <button type="button" role="tab" x-on:click="mode = 'draw'; $nextTick(() => init())" :class="mode === 'draw' ? 'bg-white text-brand-800 shadow-xs' : 'text-slate-600'" class="min-h-10 rounded-md px-4">Draw</button>
        </div>

        <div x-show="mode === 'upload'" class="flex flex-col gap-2">
            <input type="file" name="signature" accept="image/png,image/jpeg" x-on:change="pick($event)" :disabled="mode !== 'upload'"
                   class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-800 hover:file:bg-brand-100">
            <img x-show="preview" x-cloak :src="preview" alt="Preview" class="max-h-20 w-fit rounded border border-slate-200 bg-white p-1">
            <p class="text-xs text-slate-500">PNG or JPG, up to 1 MB. Sign in black ink on white paper, or use a transparent PNG.</p>
        </div>

        <div x-show="mode === 'draw'" x-cloak class="flex flex-col gap-2">
            <canvas x-ref="pad" width="600" height="200"
                    x-on:pointerdown.prevent="start($event)" x-on:pointermove.prevent="move($event)" x-on:pointerup="stop()" x-on:pointerleave="stop()"
                    class="h-40 w-full touch-none rounded-lg border border-slate-300 bg-white"></canvas>
            <button type="button" x-on:click="clear()" class="min-h-10 w-fit text-sm font-medium text-slate-600 hover:text-slate-900">Clear</button>
            <p class="text-xs text-slate-500">Sign inside the box with your finger or mouse.</p>
        </div>

        @error('signature') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @error('signature_data') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        <div class="flex flex-wrap gap-2">
            <x-button class="h-10">Save signature</x-button>
        </div>
    </form>

    @if ($current && $deleteAction)
        <form method="POST" action="{{ $deleteAction }}" x-data x-on:submit="if (! confirm('Remove this signature?')) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <button type="submit" class="min-h-10 text-sm font-medium text-red-700 hover:text-red-900">Remove signature</button>
        </form>
    @endif
</div>
