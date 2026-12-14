<?php

namespace App\Http\Controllers;

use App\Services\OpeningHours\OpeningHours;
use Illuminate\Http\JsonResponse;

/**
 * Opening hours for the homepage (resources/js/composables/useOpeningHours.ts).
 * Same data the booking slot engine uses; edited in /admin/oeffnungszeiten.
 */
final class OpeningHoursController extends Controller
{
    public function __invoke(OpeningHours $openingHours): JsonResponse
    {
        return response()->json([
            'lines' => $openingHours->germanLines(),
            'weekly' => $openingHours->weekly(),
        ])->setPublic()->setMaxAge(300);
    }
}
