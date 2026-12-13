<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

final class PasswordResetController extends Controller
{
    /**
     * POST /konto/api/passwort-vergessen. Same answer whether or not the
     * address has an account, so the form cannot be used to probe e-mails.
     */
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email']], [
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
        ]);

        Password::broker('customers')->sendResetLink(['email' => mb_strtolower($data['email'])]);

        return response()->json([
            'message' => 'Falls ein Konto mit dieser E-Mail-Adresse existiert, haben wir Ihnen einen Link zum Zurücksetzen geschickt.',
        ]);
    }

    /** POST /konto/api/passwort-neu */
    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.required' => 'Bitte wählen Sie ein Passwort.',
            'password.confirmed' => 'Die Passwörter stimmen nicht überein.',
            'password.min' => 'Das Passwort muss mindestens 8 Zeichen lang sein.',
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::broker('customers')->reset($data, function (Customer $customer, string $password): void {
            $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
            // The reset link proves the customer owns the address.
            $customer->email_verified_at ??= now();
            $customer->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Der Link ist ungültig oder abgelaufen. Bitte fordern Sie einen neuen an.',
            ]);
        }

        return response()->json(['message' => 'Ihr Passwort wurde geändert. Sie können sich jetzt anmelden.']);
    }
}
