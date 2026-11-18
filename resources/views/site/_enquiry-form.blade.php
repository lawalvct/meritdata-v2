{{-- Shared public enquiry form. Classes are supplied only for admissions. --}}
@php($isAdmission = $type === 'admission')

<form method="POST" action="{{ route('site.enquiries.store') }}" class="site-form flex flex-col gap-5" x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">

    {{-- Honeypot: kept outside the visible and keyboard-accessible form. --}}
    <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <p class="text-xs leading-6 text-slate-500">All fields are required unless marked optional.</p>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Please check the highlighted fields below. Your details have been kept so you can try again.</div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-form.input name="name" :label="$isAdmission ? 'Parent or guardian’s name' : 'Your name'" autocomplete="name" placeholder="Full name" required />
        <x-form.input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="e.g. 0803 123 4567" required />
        <div class="sm:col-span-2"><x-form.input name="email" label="Email address (optional)" type="email" autocomplete="email" placeholder="you@example.com" /></div>

        @if ($isAdmission)
            <x-form.input name="child_name" label="Child’s name" placeholder="Child’s full name" required />
            @if (! empty($classes) && $classes->isNotEmpty())
                <x-form.select name="class_sought" label="Class of interest" :options="$classes->mapWithKeys(fn ($name) => [$name => $name])" placeholder="Choose a class" required />
            @else
                <x-form.input name="class_sought" label="Class of interest" placeholder="e.g. Primary 1 or JSS 1" required />
            @endif
        @endif

        <div class="sm:col-span-2">
            <x-form.textarea name="message" :label="$isAdmission ? 'Anything you’d like us to know? (optional)' : 'Your message'" :placeholder="$isAdmission ? 'Ask a question or tell us a little about your child…' : 'How can we help you?'" rows="4" :required="! $isAdmission" />
        </div>
    </div>

    <button type="submit" class="site-button w-full disabled:cursor-wait disabled:opacity-60" :disabled="submitting">
        <span x-show="!submitting">{{ $isAdmission ? 'Send admission enquiry' : 'Send message' }}</span>
        <span x-show="submitting" x-cloak role="status">Sending…</span>
        <x-icon name="arrow-left" class="size-4 rotate-180" />
    </button>
    <p class="text-center text-xs leading-6 text-slate-500">We’ll use these details to respond to your enquiry.</p>
</form>