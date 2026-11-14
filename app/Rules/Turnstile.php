<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies a Cloudflare Turnstile token server-side.
 * Only used when config('shop.turnstile.enabled') is true.
 */
final class Turnstile implements ValidationRule
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private readonly ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Bitte bestätigen Sie die Sicherheitsprüfung.');

            return;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => $this->ip,
            ]));
            $success = $response->ok() && $response->json('success') === true;
        } catch (Throwable $e) {
            report($e);
            $success = false;
        }

        if (! $success) {
            $fail('Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.');
        }
    }
}
