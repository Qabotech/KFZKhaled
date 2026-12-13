<?php

namespace App\Http\Controllers;

use App\Services\OpeningHours\OpeningHours;
use Illuminate\Http\JsonResponse;

/**
 * Opening hours for the homepage contact section (HomePage.vue).
 * Same data the booking slot engine uses.
 */
final class OpeningHoursController extends Controller
{
    public function __invoke(OpeningHours $openingHours): JsonResponse
    {
        return response()->json([
            'lines' => $openingHours->germanLines(),
            'source' => $openingHours->source(),
            'syncedAt' => $openingHours->syncedAt()?->toIso8601String(),
        ])->setPublic()->setMaxAge(3600);
    }
}
