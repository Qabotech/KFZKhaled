<?php

namespace Database\Factories;

use App\Models\Popup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Popup>
 */
class PopupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Reifenwechsel-Aktion',
            'body' => "Bis Ende des Monats 20 % auf den Reifenwechsel.\nJetzt Termin sichern!",
            'image_path' => null,
            'button_label' => 'Termin buchen',
            'button_url' => '/termin',
            'starts_on' => null,
            'ends_on' => null,
            'active' => true,
        ];
    }
}
