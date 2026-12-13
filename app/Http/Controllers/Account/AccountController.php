<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class AccountController extends Controller
{
    /**
     * DELETE /konto/api/konto: deletes the account (password required).
     * Appointments are kept: they follow their own retention (shop.booking.retention_months).
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:customer']], [
            'password.required' => 'Bitte geben Sie Ihr Passwort ein.',
            'password.current_password' => 'Das Passwort ist falsch.',
        ]);

        /** @var Customer $customer */
        $customer = $request->user('customer');

        Auth::guard('customer')->logout();
        $customer->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['customer' => null]);
    }
}
