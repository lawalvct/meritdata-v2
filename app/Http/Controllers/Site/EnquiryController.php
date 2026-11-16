<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Services\StudentRegistrar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Public enquiry form. Spam protection is a hidden honeypot field plus throttling (no captcha package).
 */
class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $back = $request->input('type') === 'admission' ? route('site.admissions').'#enquire' : route('site.contact').'#message';

        // Bots fill the hidden "website" box; pretend it worked and save nothing.
        if ($request->filled('website')) {
            return redirect($back)->with('status', 'Thank you. We will get back to you shortly.');
        }

        $request->merge(['phone' => StudentRegistrar::normalizePhone((string) $request->input('phone'))]);

        $data = $request->validate([
            'type' => ['required', Rule::in(['contact', 'admission'])],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'digits_between:10,15'],
            'email' => ['nullable', 'email', 'max:150'],
            'child_name' => ['nullable', 'required_if:type,admission', 'string', 'max:150'],
            'class_sought' => ['nullable', 'required_if:type,admission', 'string', 'max:100'],
            'message' => [$request->input('type') === 'contact' ? 'required' : 'nullable', 'string', 'max:2000'],
        ], [
            'phone.digits_between' => 'Enter a phone number we can call, e.g. 0803 123 4567.',
            'child_name.required_if' => 'Tell us the child\'s name.',
            'class_sought.required_if' => 'Tell us which class you are enquiring about.',
            'message.required' => 'Please write your message.',
        ]);

        $enquiry = Enquiry::query()->create($data);

        try {
            if (config('school.email')) {
                Mail::to(config('school.email'))->send(new EnquiryReceived($enquiry));
            }
        } catch (\Throwable $e) {
            // The enquiry is saved; a mail problem must never lose it or show the visitor an error.
            report($e);
        }

        return redirect($back)->with('status', 'Thank you. We will get back to you shortly.');
    }
}
