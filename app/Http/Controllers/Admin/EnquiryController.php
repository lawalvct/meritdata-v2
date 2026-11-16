<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inbox for website enquiries; mark them handled once someone has called back.
 */
class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $show = $request->query('show', 'new');

        return view('admin.enquiries.index', [
            'enquiries' => Enquiry::query()
                ->when($show === 'new', fn ($query) => $query->unhandled())
                ->when($show === 'handled', fn ($query) => $query->whereNotNull('handled_at'))
                ->latest()->paginate(20)->withQueryString(),
            'show' => $show,
            'newCount' => Enquiry::query()->unhandled()->count(),
        ]);
    }

    public function update(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->update(['handled_at' => $enquiry->isHandled() ? null : now()]);

        return back()->with('status', $enquiry->isHandled() ? 'Marked as handled.' : 'Moved back to new.');
    }
}
