<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class EmailVerificationController extends Controller
{
    /**
     * GET /konto/email/bestaetigen/{id}/{hash} (signed link from the e-mail).
     * Works without being logged in, e.g. when opened on another device.
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $customer = Customer::find($id);

        if (! $request->hasValidSignature() || ! $customer || ! hash_equals(sha1($customer->getEmailForVerification()), $hash)) {
            return redirect('/konto?bestaetigt=ungueltig');
        }

        if ($customer->markEmailAsVerified()) {
            event(new Verified($customer));
        }

        return redirect('/konto?bestaetigt=1');
    }

    /** POST /konto/api/email/erneut-senden */
    public function resend(Request $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        if (! $customer->hasVerifiedEmail()) {
            $customer->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'Wir haben Ihnen einen neuen Bestätigungslink geschickt.']);
    }
}
