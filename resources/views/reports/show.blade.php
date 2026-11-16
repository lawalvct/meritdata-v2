@extends('layouts.app')

@section('title', $card['student']->full_name.' · '.$card['term']->name)
@section('heading', 'Report card')

@section('content')
    @include('reports._styles')

    <x-page-header :back="$back" back-label="Back">
        <x-button :href="route('report-cards.pdf', $card['result'])" icon="document-chart-bar">Download PDF</x-button>
    </x-page-header>

    <div class="rc-screen">
        @include('reports._card', ['card' => $card])
    </div>
@endsection
