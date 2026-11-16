@extends('layouts.app')

@section('title', 'Enquiries')
@section('heading', 'Enquiries')

@section('content')
    <x-page-header description="Messages and admission enquiries from the school website. Mark each one handled after you've replied." />

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['new' => 'New ('.$newCount.')', 'handled' => 'Handled', 'all' => 'All'] as $value => $label)
            <a href="{{ route('admin.enquiries.index', ['show' => $value]) }}"
               @class(['inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium', 'border-brand-700 bg-brand-700 text-white' => $show === $value, 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $show !== $value])>{{ $label }}</a>
        @endforeach
    </div>

    @if ($enquiries->isEmpty())
        <x-card><x-empty icon="inbox" title="Nothing here">{{ $show === 'new' ? 'No new enquiries. You are all caught up.' : 'No enquiries to show.' }}</x-empty></x-card>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($enquiries as $enquiry)
                <li class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $enquiry->name }}
                                <x-badge :color="$enquiry->type === 'admission' ? 'brand' : 'gray'" class="ml-1 align-middle">{{ $enquiry->type === 'admission' ? 'Admission' : 'Message' }}</x-badge>
                            </p>
                            <p class="text-sm text-slate-500">{{ $enquiry->created_at->format('j M Y, g:i a') }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}">
                            @csrf @method('PUT')
                            <x-button :variant="$enquiry->isHandled() ? 'ghost' : 'secondary'" class="h-9">{{ $enquiry->isHandled() ? 'Move back to new' : 'Mark handled' }}</x-button>
                        </form>
                    </div>

                    <p class="mt-2 text-sm">
                        <a href="tel:{{ $enquiry->phone }}" class="font-medium text-brand-700">{{ $enquiry->phone }}</a>
                        @if ($enquiry->email) · <a href="mailto:{{ $enquiry->email }}" class="text-brand-700">{{ $enquiry->email }}</a> @endif
                    </p>
                    @if ($enquiry->type === 'admission')
                        <p class="mt-1 text-sm text-slate-700">Child: <strong>{{ $enquiry->child_name }}</strong> · Class: <strong>{{ $enquiry->class_sought }}</strong></p>
                    @endif
                    @if ($enquiry->message)
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $enquiry->message }}</p>
                    @endif
                    @if ($enquiry->isHandled()) <p class="mt-2 text-xs text-slate-400">Handled {{ $enquiry->handled_at->format('j M Y') }}</p> @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $enquiries->links() }}</div>
    @endif
@endsection
