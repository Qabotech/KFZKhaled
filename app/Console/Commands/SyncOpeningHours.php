<?php

namespace App\Console\Commands;

use App\Services\OpeningHours\GooglePlacesClient;
use App\Services\OpeningHours\GooglePlacesException;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Pulls the regular opening hours from the shop's Google Maps profile
 * (Places API (New)) and stores them for the homepage and the booking
 * slot engine. On any error the previously active hours stay in effect.
 */
class SyncOpeningHours extends Command
{
    protected $signature = 'opening-hours:sync
        {--dry-run : Show the Google hours and the differences without saving}
        {--find : Search Google for the shop and print its place id}';

    protected $description = 'Sync opening hours from Google Maps (Places API)';

    private const DAY_NAMES = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];

    public function handle(GooglePlacesClient $google, OpeningHours $hours): int
    {
        if (blank(config('services.google_places.key'))) {
            $this->error('GOOGLE_PLACES_API_KEY fehlt in der .env. Es gelten die Zeiten aus config/shop.php.');

            return self::FAILURE;
        }

        try {
            return $this->option('find') ? $this->find($google) : $this->sync($google, $hours);
        } catch (GooglePlacesException $e) {
            Log::warning('opening-hours:sync failed, keeping current hours', ['error' => $e->getMessage()]);
            $this->error($e->getMessage());
            $this->line('Die bisherigen Öffnungszeiten bleiben aktiv.');

            return self::FAILURE;
        }
    }

    private function find(GooglePlacesClient $google): int
    {
        $shop = config('shop');
        $query = "{$shop['name']}, {$shop['address']['street']}, {$shop['address']['zip_city']}";
        $places = $google->searchPlaces($query);

        if ($places === []) {
            $this->warn("Kein Treffer für \"{$query}\".");

            return self::FAILURE;
        }

        $this->table(['Place ID', 'Name', 'Adresse'], array_map(fn (array $p): array => [$p['id'], $p['name'], $p['address']], $places));
        $this->line('Passende Place ID als GOOGLE_PLACE_ID in die .env eintragen.');

        return self::SUCCESS;
    }

    private function sync(GooglePlacesClient $google, OpeningHours $hours): int
    {
        $placeId = config('services.google_places.place_id');

        if (blank($placeId)) {
            $this->error('GOOGLE_PLACE_ID fehlt in der .env. Mit --find nachschlagen.');

            return self::FAILURE;
        }

        $current = $hours->weekly();
        $fetched = $google->fetchRegularHours($placeId);

        $this->table(['Tag', "Aktuell ({$hours->source()})", 'Google', ''], array_map(fn (int $day): array => [
            self::DAY_NAMES[$day],
            self::format($current[$day] ?? []),
            self::format($fetched[$day]),
            ($current[$day] ?? []) === $fetched[$day] ? '' : 'geändert',
        ], range(1, 7)));

        if ($this->option('dry-run')) {
            $this->line('Probelauf: nichts gespeichert.');

            return self::SUCCESS;
        }

        $hours->store($fetched);
        $this->info('Öffnungszeiten von Google übernommen.');

        return self::SUCCESS;
    }

    /** @param  list<array{0: string, 1: string}>  $intervals */
    private static function format(array $intervals): string
    {
        return $intervals === []
            ? 'geschlossen'
            : implode(', ', array_map(fn (array $i): string => "{$i[0]}–{$i[1]}", $intervals));
    }
}
