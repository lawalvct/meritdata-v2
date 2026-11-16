{{-- Enquiry form. $type: 'admission' | 'contact'. $classes optional list of class names for the admission dropdown. --}}
@php($isAdmission = $type === 'admission')

<form method="POST" action="{{ route('site.enquiries.store') }}" class="flex flex-col gap-4">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">

    {{-- Honeypot: invisible to people, tempting to bots. --}}
    <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="name" :label="$isAdmission ? 'Your name (parent or guardian)' : 'Your name'" autocomplete="name" required />
        <x-form.input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" required />
        <div class="sm:col-span-2"><x-form.input name="email" label="Email (optional)" type="email" autocomplete="email" /></div>

        @if ($isAdmission)
            <x-form.input name="child_name" label="Child's name" required />
            @if (! empty($classes) && $classes->isNotEmpty())
                <x-form.select name="class_sought" label="Class" :options="$classes->mapWithKeys(fn ($name) => [$name => $name])" placeholder="Choose a class…" required />
            @else
                <x-form.input name="class_sought" label="Class" placeholder="e.g. JSS 1" required />
            @endif
        @endif

        <div class="sm:col-span-2">
            <x-form.textarea name="message" :label="$isAdmission ? 'Anything else we should know? (optional)' : 'Message'" rows="4" :required="! $isAdmission" />
        </div>
    </div>

    <div><x-button class="w-full sm:w-auto">{{ $isAdmission ? 'Send admission enquiry' : 'Send message' }}</x-button></div>
</form>
