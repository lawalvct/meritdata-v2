@extends('layouts.site')

@section('title', 'Contact')
@section('description', 'Contact '.config('school.name').': address, phone numbers and a message form.')

@section('content')
    <section class="bg-brand-900 py-14 text-white">
        <div class="mx-auto max-w-6xl px-4"><h1 class="text-3xl font-bold">Contact us</h1></div>
    </section>

    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-2">
        <div class="space-y-6">
            <div>
                <h2 class="font-bold text-slate-900">Address</h2>
                <p class="mt-1 text-slate-600">{{ config('school.address') }}</p>
            </div>
            <div>
                <h2 class="font-bold text-slate-900">Phone</h2>
                <ul class="mt-1 space-y-1">@foreach (config('school.phones') as $phone) <li><a href="tel:{{ $phone }}" class="text-brand-700 hover:underline">{{ $phone }}</a></li> @endforeach</ul>
            </div>
            @if (config('school.email'))
                <div>
                    <h2 class="font-bold text-slate-900">Email</h2>
                    <a href="mailto:{{ config('school.email') }}" class="text-brand-700 hover:underline">{{ config('school.email') }}</a>
                </div>
            @endif
            <iframe title="Map showing {{ config('school.name') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    src="https://www.google.com/maps?q={{ urlencode(config('school.address')) }}&output=embed"
                    class="h-64 w-full rounded-xl border border-slate-200"></iframe>
        </div>

        <div id="message" class="scroll-mt-24 rounded-2xl border border-slate-200 p-6 shadow-xs">
            <h2 class="text-xl font-bold text-slate-900">Send us a message</h2>
            <div class="mt-4"><x-flash /></div>
            @include('site._enquiry-form', ['type' => 'contact'])
        </div>
    </div>
@endsection
