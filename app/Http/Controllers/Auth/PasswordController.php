<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Changing your own password: forced after logging in with a temporary password,
 * or by choice from the profile page.
 */
class PasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('profile.edit');
        }

        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $wasForced = $user->must_change_password;

        $validated = $request->validateWithBag('updatePassword', [
            // Someone on a temporary password has just typed it to log in, so it isn't asked again.
            'current_password' => [Rule::requiredIf(! $wasForced), 'nullable', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], [
            'password' => 'new password',
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(
                ['password' => 'Choose a password that is different from your current one.'],
                'updatePassword',
            );
        }

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        return redirect()
            ->route($wasForced ? 'dashboard' : 'profile.edit')
            ->with('status', 'Your password has been changed.');
    }
}
