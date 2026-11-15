<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One "login" box that accepts an email address, a username (admission no, staff no)
 * or a phone number (REBUILD_PLAN §3).
 */
class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Enter your email, phone number or admission number.',
        ];
    }

    /**
     * Attempt to authenticate with the given credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $login = trim($this->string('login')->toString());

        $credentials = [
            ...$this->identifierCredentials($login),
            'password' => $this->string('password')->toString(),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Work out which column the typed identifier refers to.
     *
     * A username match wins over a phone match, so a parent (whose username is their
     * phone number) is found first when a staff member shares the same phone.
     *
     * @return array<string, string>
     */
    private function identifierCredentials(string $login): array
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $login];
        }

        if (User::where('username', $login)->exists()) {
            return ['username' => $login];
        }

        $phone = self::normalizePhone($login);

        if (User::where('username', $phone)->exists()) {
            return ['username' => $phone];
        }

        return ['phone' => $phone];
    }

    /**
     * Turn "+234 803 123 4567" or "0803-123-4567" into the stored form "08031234567".
     */
    public static function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            return '0'.substr($digits, 3);
        }

        return $digits;
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')->trim()->toString()).'|'.$this->ip());
    }
}
