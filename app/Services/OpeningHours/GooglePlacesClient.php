<?php

namespace App\Services\OpeningHours;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Minimal client for the Google Places API (New), server-side only.
 *
 * @see https://developers.google.com/maps/documentation/places/web-service/place-details
 */
final class GooglePlacesClient
{
    public const BASE_URL = 'https://places.googleapis.com/v1';

    public function __construct(private readonly string $apiKey) {}

    /**
     * Regular weekly hours of a place in the format of config('shop.opening_hours'):
     * ISO weekday (1 = Monday … 7 = Sunday) => sorted list of [open, close] (HH:MM).
     *
     * @return array<int, list<array{0: string, 1: string}>>
     *
     * @throws GooglePlacesException
     */
    public function fetchRegularHours(string $placeId): array
    {
        $body = $this->send(fn (PendingRequest $http) => $http
            ->withHeaders(['X-Goog-FieldMask' => 'regularOpeningHours'])
            ->get(self::BASE_URL.'/places/'.rawurlencode($placeId)));

        $periods = $body['regularOpeningHours']['periods'] ?? null;

        if (! is_array($periods) || $periods === []) {
            throw new GooglePlacesException('Google liefert für diesen Ort keine Öffnungszeiten.');
        }

        return self::mapPeriods($periods);
    }

    /**
     * Text search, used once to find the place id of the shop.
     *
     * @return list<array{id: string, name: string, address: string}>
     *
     * @throws GooglePlacesException
     */
    public function searchPlaces(string $query): array
    {
        $body = $this->send(fn (PendingRequest $http) => $http
            ->withHeaders(['X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress'])
            ->post(self::BASE_URL.'/places:searchText', ['textQuery' => $query, 'languageCode' => 'de']));

        return array_values(array_map(fn (array $place): array => [
            'id' => (string) ($place['id'] ?? ''),
            'name' => (string) ($place['displayName']['text'] ?? ''),
            'address' => (string) ($place['formattedAddress'] ?? ''),
        ], $body['places'] ?? []));
    }

    /**
     * Google periods use day 0 = Sunday … 6 = Saturday. Only same-day
     * intervals are accepted: the slot engine cannot book across midnight.
     *
     * @param  array<mixed>  $periods
     * @return array<int, list<array{0: string, 1: string}>>
     *
     * @throws GooglePlacesException
     */
    public static function mapPeriods(array $periods): array
    {
        $week = array_fill_keys(range(1, 7), []);

        foreach ($periods as $period) {
            $open = $period['open'] ?? null;
            $close = $period['close'] ?? null;

            if (! is_array($open) || ! is_array($close)) {
                throw new GooglePlacesException('Rund um die Uhr geöffnet wird nicht unterstützt.');
            }

            if (($open['day'] ?? null) !== ($close['day'] ?? null)) {
                throw new GooglePlacesException('Öffnungszeiten über Mitternacht werden nicht unterstützt.');
            }

            $day = (int) $open['day'];
            $isoDay = $day === 0 ? 7 : $day;
            $week[$isoDay][] = [self::time($open), self::time($close)];
        }

        foreach ($week as &$intervals) {
            usort($intervals, fn (array $a, array $b): int => strcmp($a[0], $b[0]));
        }
        unset($intervals);

        if (! OpeningHours::isValidWeek($week)) {
            throw new GooglePlacesException('Google liefert ungültige oder überlappende Öffnungszeiten.');
        }

        return $week;
    }

    /** @param  array<string, mixed>  $point */
    private static function time(array $point): string
    {
        return sprintf('%02d:%02d', (int) ($point['hour'] ?? 0), (int) ($point['minute'] ?? 0));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     *
     * @throws GooglePlacesException
     */
    private function send(callable $call): array
    {
        try {
            $response = $call(Http::acceptJson()->timeout(10)->withHeaders(['X-Goog-Api-Key' => $this->apiKey]));
        } catch (Throwable $e) {
            throw new GooglePlacesException('Google Places API nicht erreichbar: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? $response->body();

            throw new GooglePlacesException("Google Places API Fehler {$response->status()}: {$message}");
        }

        return (array) $response->json();
    }
}
