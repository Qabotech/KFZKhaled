<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessageMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kontakt page form (resources/js/pages/KontaktPage.vue). The message is
 * only e-mailed to the shop, never stored.
 */
final class ContactController extends Controller
{
    public function __invoke(ContactRequest $request): JsonResponse
    {
        if ($request->isSpam()) {
            // Pretend success so bots don't learn about the honeypot.
            return response()->json(['sent' => true]);
        }

        try {
            Mail::to(config('shop.notification_email'))
                ->send(new ContactMessageMail($request->safe()->only(['name', 'email', 'phone', 'message'])));
        } catch (Throwable $e) {
            // Unlike a booking nothing is stored, so the visitor must know it failed.
            report($e);

            return response()->json([
                'message' => 'Ihre Nachricht konnte leider nicht gesendet werden. Bitte rufen Sie uns an: '.config('shop.phone'),
            ], 503);
        }

        return response()->json(['sent' => true]);
    }
}
