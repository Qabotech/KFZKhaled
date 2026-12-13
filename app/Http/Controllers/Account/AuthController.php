<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Customer register/login/logout (JSON, guard "customer"). Admins use
 * App\Http\Controllers\Admin\AuthController and the "web" guard.
 */
final class AuthController extends Controller
{
    /** GET /konto/api/me: the logged-in customer or null (also sets the XSRF cookie). */
    public function me(): JsonResponse
    {
        $customer = Auth::guard('customer')->user();

        return response()->json(['customer' => $customer instanceof Customer ? self::present($customer) : null]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'privacy' => ['accepted'],
        ], [
            'name.required' => 'Bitte geben Sie Ihren Namen ein.',
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'email.unique' => 'Für diese E-Mail-Adresse gibt es bereits ein Konto. Bitte melden Sie sich an.',
            'password.required' => 'Bitte wählen Sie ein Passwort.',
            'password.confirmed' => 'Die Passwörter stimmen nicht überein.',
            'password.min' => 'Das Passwort muss mindestens 8 Zeichen lang sein.',
            'privacy.accepted' => 'Bitte bestätigen Sie die Datenschutzerklärung.',
        ]);

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);

        $customer->sendEmailVerificationNotification();

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return response()->json(['customer' => self::present($customer)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'password.required' => 'Bitte geben Sie Ihr Passwort ein.',
        ]);
        $credentials['email'] = mb_strtolower($credentials['email']);

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'E-Mail-Adresse oder Passwort ist falsch.']);
        }

        $request->session()->regenerate();

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        return response()->json(['customer' => self::present($customer)]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['customer' => null]);
    }

    /** @return array{name: string, email: string, phone: ?string, emailVerified: bool} */
    public static function present(Customer $customer): array
    {
        return [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'emailVerified' => $customer->hasVerifiedEmail(),
        ];
    }
}
