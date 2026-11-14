<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Services as listed on the home page ("Unsere Leistungen").
 *
 * TODO(go-live): duration_minutes and price_from are PLACEHOLDERS (60 min,
 * no price). Replace them with the shop's real values, here or in the
 * admin area (/admin/leistungen), before the booking flow goes live.
 */
class ServiceSeeder extends Seeder
{
    private const SERVICES = [
        ['Kfz-Reparaturen aller Art', 'Vom kleinen Schaden bis zur komplexen Instandsetzung.'],
        ['Elektronische Fahrzeugdiagnose', 'Fehlersuche mit moderner Diagnosetechnik.'],
        ['Reifenservice & Reifenwechsel', 'Montage, Auswuchten und Saisonwechsel.'],
        ['Inspektion nach Herstellervorgaben', 'Fachgerecht durchgeführt und vollständig dokumentiert.'],
        ['Klimaservice', 'Wartung, Reinigung und Reparatur der Klimaanlage.'],
        ['Motoreninstandsetzung', 'Reparaturen bei Motorschäden oder Verschleiß.'],
        ['TÜV / HU & AU Service', 'Vorabkontrolle und Prüfstellenfahrt inklusive.'],
        ['Bremsenservice', null],
        ['Ölwechsel', null],
        ['Auspuffarbeiten', null],
        ['Fahrwerkswartung', null],
    ];

    public function run(): void
    {
        foreach (self::SERVICES as $index => [$name, $description]) {
            Service::updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'duration_minutes' => 60, // TODO(go-live): real duration
                    'price_from' => null,     // TODO(go-live): real "ab" price or keep null
                    'active' => true,
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }
    }
}
